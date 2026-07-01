<?php

namespace App\Http\Controllers;

use App\Models\UserVideo;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VideoController extends Controller
{
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'video_base64' => 'required|string',
            ]);

            $videoBase64 = $validatedData['video_base64'];

            if (preg_match('/^data:(video\/\w+);base64,/', $videoBase64, $matches)) {
                $mimeType = $matches[1];
                $extension = explode('/', $mimeType)[1];
                $videoBase64 = preg_replace('/^data:video\/\w+;base64,/', '', $videoBase64);
            } else {
                return response()->json([
                    'message' => 'Invalid video data format',
                ], 400);
            }

            $videoData = base64_decode($videoBase64);

            if (!$videoData) {
                return response()->json([
                    'message' => 'Invalid base64 data',
                ], 400);
            }

            $fileName = uniqid() . '.' . $extension;

            $filePath = 'videos/' . $fileName;
            if (!Storage::disk('public')->put($filePath, $videoData)) {
                return response()->json([
                    'message' => 'Failed to save video file',
                ], 500);
            }

            $previewFileName = uniqid() . '.png';
            $previewFilePath = 'previews/' . $previewFileName;

            $ffmpeg = FFMpeg::create();
            $videoFile = $ffmpeg->open(Storage::disk('public')->path($filePath));

            $videoFile->frame(TimeCode::fromSeconds(1))
                ->save(Storage::disk('public')->path($previewFilePath));

            $user = Auth::user();

            $video = UserVideo::create([
                'title' => $fileName,
                'file_path' => $filePath,
                'user_id' => $user->id,
                'preview_file' => $previewFilePath,
            ]);

            return response()->json([
                'message' => 'Video uploaded successfully',
                'status' => true,
                'video' => $video,
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
                'status' => false
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred during video upload',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getUserVideos(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = Auth::user();

            $videos = UserVideo::where('user_id', $user->id)->orderBy('created_at', 'desc')->get();

            return response()->json([
                'status' => true,
                'videos' => $videos,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while fetching videos',
                'error' => $e->getMessage(),
                'status' => false
            ], 500);
        }
    }

    public function deleteUserVideo(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'video_id' => 'required|exists:user_videos,id',
            ]);

            $video = UserVideo::findOrFail($validatedData['video_id']);

            if ($video->user_id !== Auth::id()) {
                return response()->json([
                    'message' => 'You do not have permission to delete this video',
                    'status' => false
                ], 403);
            }

            $video->delete();

            if (Storage::disk('public')->exists($video->file_path)) {
                Storage::disk('public')->delete($video->file_path);
            }

            return response()->json([
                'message' => 'Video deleted successfully',
                'status' => true,
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
                'status' => false,
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while deleting the video',
                'error' => $e->getMessage(),
                'status' => false,
            ], 500);
        }
    }

    public function deleteUserVideos(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = Auth::user();

            $videos = UserVideo::where('user_id', $user->id)->get();

            foreach ($videos as $video) {
                if (Storage::disk('public')->exists($video->file_path)) {
                    Storage::disk('public')->delete($video->file_path);
                }
                $video->delete();
            }

            return response()->json([
                'message' => 'All videos deleted successfully',
                'status' => true,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while deleting videos',
                'error' => $e->getMessage(),
                'status' => false,
            ], 500);
        }
    }
}
