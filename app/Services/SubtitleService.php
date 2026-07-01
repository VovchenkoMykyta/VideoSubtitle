<?php

namespace App\Services;

use Illuminate\Support\Str;

class SubtitleService
{
    public function createAssFile(string $transcript, array $timestamps): string
    {
        $fileName = '/subtitles/' . Str::random(10) . '.ass';
        $assFilePath = storage_path('app/public' . $fileName);

        $assContent = "[Script Info]\n";
        $assContent .= "Title: Subtitles\n";
        $assContent .= "Original Script: Generated\n";
        $assContent .= "ScriptType: v4.00\n";
        $assContent .= "Collisions: Normal\n";
        $assContent .= "PlayDepth: 0\n\n";

        $assContent .= "[Styles]\n";
        $assContent .= "Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n";
        $assContent .= "Style: Default,Roboto,28,&H00FFB0B0,&H00B0B0B0,&H00303030,&H80000008,-1,0,0,0,100,100,0.00,0.00,1,1.00,2.00,7,30,10,30,0\n\n";

        $assContent .= "[Events]\n";
        $assContent .= "Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n";

        foreach ($timestamps as $timestamp) {
            $startTime = $this->formatTime($timestamp['startTime']);
            $endTime = $this->formatTime($timestamp['endTime']);
            $words = $timestamp['word'];
            $assContent .= "Dialogue: 0," . $startTime . "," . $endTime . ",Default,,0,0,0,,{$words}\n";
        }

//        for ($i = 0; $i < count($timestamps); $i++) {
//            $word = $timestamps[$i]['word'];
//            $currentLine .= ($currentLine ? ' ' : '') . $word;
//
//            $nextWordStartTime = $i < count($timestamps) - 1 ? $timestamps[$i + 1]['startTime'] : null;
//            $endTime = $this->formatTime($timestamps[$i]['endTime']);
//
//            if ($nextWordStartTime && strtotime($nextWordStartTime) - strtotime($startTime) >= 1 || count(explode(' ', $currentLine)) >= 3) {
//                $assContent .= "Dialogue: 0," . $startTime . "," . $endTime . ",Default,,0,0,0,,{$currentLine}\n";
//                $index++;
//                $currentLine = '';
//                if ($nextWordStartTime) {
//                    $startTime = $this->formatTime($nextWordStartTime);
//                }
//            }
//        }

//        if ($currentLine) {
//            $assContent .= "Dialogue: 0," . $startTime . "," . $endTime . ",Default,,0,0,0,,{$currentLine}\n";
//        }

        file_put_contents($assFilePath, $assContent);
        return $fileName;
    }

    private function formatTime($time): string
    {
        $seconds = (float)str_replace(['s', ' '], '', $time);

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $wholeSeconds = floor($seconds % 60);

        $milliseconds = ($seconds - floor($seconds)) * 100;

        return sprintf('%02d:%02d:%02d.%02d', $hours, $minutes, $wholeSeconds, $milliseconds);
    }

    public function mergeSubtitlesWithVideo($videoPath, $assPath, $outputVideoPath): void
    {
//        var_dump($videoPath, $assPath, $outputVideoPath );
//        shell_exec("ffmpeg -y -i " . $videoPath . "-vf ass=" . $assPath . " -c:a copy " . $outputVideoPath);
        $command = "ffmpeg -y -i " . escapeshellarg($videoPath) . " -vf subtitles=" . escapeshellarg($assPath) . " -c:a copy " . escapeshellarg($outputVideoPath);

        // Путь к файлу логов
        $logFilePath = __DIR__ . '/ffmpeg_errors.log';

        // Создаем дескрипторы потоков
        $descriptors = [
            1 => ["pipe", "w"], // Стандартный вывод
            2 => ["pipe", "w"], // Вывод ошибок
        ];

        // Открываем процесс
        $process = proc_open($command, $descriptors, $pipes);

        if (is_resource($process)) {
            // Читаем ошибки
            $errors = stream_get_contents($pipes[2]);

            fclose($pipes[1]);
            fclose($pipes[2]);

            // Закрываем процесс
            $returnCode = proc_close($process);

            // Логируем ошибки, если они есть
            if ($returnCode !== 0 && !empty($errors)) {
                // Форматируем сообщение для логирования
                $errorMessage = "[" . date("Y-m-d H:i:s") . "] Ошибка при выполнении команды:\n" . $errors . "\n\n";

                // Записываем ошибку в файл
                file_put_contents($logFilePath, $errorMessage, FILE_APPEND);
            }
        } else {
            file_put_contents($logFilePath, "[" . date("Y-m-d H:i:s") . "] Не удалось запустить процесс.\n\n", FILE_APPEND);
        }
    }

}
