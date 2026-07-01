<?php

namespace App\Http\Controllers;

use App\Models\UserVideo;
use App\Services\SubtitleService;
use Google\Cloud\Speech\V1\RecognitionAudio;
use Google\Cloud\Speech\V2\Client\SpeechClient;
use Google\Cloud\Speech\V1\RecognitionConfig;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubController extends Controller
{
    protected SubtitleService $subtitleService;
    public function __construct(SubtitleService $subtitleService)
    {
        $this->subtitleService = $subtitleService;
    }

    public function getVideoSubtitles(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'video_id' => 'required|exists:user_videos,id',
            'language_code' => 'required'
        ]);

        $video = UserVideo::where('id',$data['video_id'])->first();

        $videoPath = 'app/public/' . $video->file_path;
        $audioPath = storage_path('app/public/audios/' . Str::random(10) . '.mp3' );

        shell_exec("ffmpeg -i " . storage_path($videoPath) . " -ac 1 -ar 16000 -vn $audioPath");
        $audioContent = base64_encode(file_get_contents($audioPath));

        $config = [
            'encoding' => 'MP3',
            'sampleRateHertz' => 16000,
            'languageCode' => $data['language_code'],
            'audioChannelCount' => 1,
            'enableWordTimeOffsets' => true,
            'model' => 'latest_long',
            'enableWordConfidence' => true,
            'enableSpokenPunctuation' => false,
        ];
        $client = new Client();
        $apiKey = env('GOOGLE_API_KEY');
        try {
            $response = $client->post("https://speech.googleapis.com/v1p1beta1/speech:longrunningrecognize?key=" . $apiKey, [
                'json' => [
                    'config' => $config,
                    'audio' => ['content' => $audioContent],
                ],
            ]);

            $operation = json_decode($response->getBody()->getContents(), true);
            $operationName = $operation['name'];
        } catch (GoogleException $e) {
            return response()->json(['error' => 'Error initiating speech recognition: ' . $e->getMessage()], 500);
        }

        $transcript = $this->pollOperation($client, $operationName, $apiKey);

        $video->update(['subtitle_text' => $transcript['transcript']]);

        return response()->json([
            'transcript' => $transcript,
            'video_id' => $data['video_id'],
            'status' => 200,
        ], 201);
    }

    public function saveSubtitlesWithVideo(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $request->validate([
                'video_id' => 'required|exists:user_videos,id',
                'timestamps' => 'required',
                'settings' => 'sometimes|array',
            ]);

            $video = UserVideo::findOrFail($data['video_id']);
            $videoPath = 'app/public/' . $video->file_path;
            $saveFileName = 'videos/' . Str::random(15) . '.mp4';
            $outputFile = 'app/public/' . $saveFileName;

            $assPath = $this->subtitleService->createAssFile('', $data['timestamps']);

            sleep(10);

            $this->subtitleService->mergeSubtitlesWithVideo(
                storage_path($videoPath),
                storage_path('app/public' . $assPath),
                storage_path($outputFile)
            );

            $video->update([
                'subtitles_file' => $assPath,
                'video_subtitles' => $saveFileName
            ]);

            return response()->json([
                'status' => 200,
                'message' => 'Video with subtitles has been saved',
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 422,
                'errors' => $e->errors(),
            ], 422);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Video not found',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while saving the video with subtitles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    private function pollOperation($client, $operationName, $apiKey): array
    {
        $transcript = [];
        $timestamps = [];

        for ($i = 0; $i < 10; $i++) {
            sleep(5);

            $response = $client->get("https://speech.googleapis.com/v1/operations/$operationName?key=$apiKey");
            $result = json_decode($response->getBody()->getContents(), true);

            if (isset($result['done']) && $result['done'] === true) {
                if (isset($result['response']['results'])) {
                    foreach ($result['response']['results'] as $res) {
                        $transcript[] = $res['alternatives'][0]['transcript'];

                        foreach ($res['alternatives'][0]['words'] as $wordInfo) {
                            $timestamps[] = [
                                'word' => $wordInfo['word'],
                                'startTime' => $wordInfo['startTime'],
                                'endTime' => $wordInfo['endTime'],
                            ];
                        }
                    }
                }
                break;
            }
        }

        return [
            'transcript' => implode("\n", $transcript),
            'timestamps' => $timestamps,
        ];
    }
}
