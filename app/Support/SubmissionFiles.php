<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\TemporaryUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class SubmissionFiles
{
    public const EXPLANATION = 'Thuyết minh - ';
    public const VIDEO = 'Video thuyết minh - ';
    public const EVIDENCE = 'Minh chứng bổ sung - ';
    public const MB = 1048576;

    public static function type(object $document): string
    {
        $name = (string) $document->name;
        if (Str::startsWith($name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX)) return 'registration_letter';
        if (Str::startsWith($name, self::EXPLANATION)) return 'explanation';
        if (Str::startsWith($name, self::VIDEO)) return 'video';
        if (Str::startsWith($name, self::EVIDENCE)) return 'evidence'; // Minh chứng có thể là video, không lẫn với video thuyết minh.
        if ((Str::startsWith((string)($document->mime_type ?? ''),'video/') || ($document->mime_type ?? null)==='application/mp4') && Str::endsWith(Str::lower($name),'.mp4')) return 'video';
        return 'evidence'; // Existing unclassified documents remain visible as evidence.
    }

    /** Tệp phát được dạng video: video thuyết minh hoặc video minh chứng. */
    public static function isVideo(object $document): bool
    {
        $mime = (string) ($document->mime_type ?? '');

        return self::type($document) === 'video' || Str::startsWith($mime, 'video/') || $mime === 'application/mp4';
    }

    public static function prefix(string $type): string
    {
        return match ($type) {
            'explanation' => self::EXPLANATION,
            'video' => self::VIDEO,
            'evidence' => self::EVIDENCE,
            default => '',
        };
    }

    public static function validate(string $type, string $name, string $mime, int $size): void
    {
        $extension = Str::lower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = match ($type) {
            'explanation', 'registration_letter' => ['pdf' => ['application/pdf']],
            'video' => ['mp4' => ['video/mp4', 'application/mp4']],
            'evidence' => ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'mp4' => ['video/mp4', 'application/mp4']],
            default => [],
        };
        $limit = match ($type) {
            'explanation' => 20 * self::MB,
            'video' => 500 * self::MB,
            'registration_letter' => 50 * self::MB,
            default => 500 * self::MB,
        };
        if (!isset($allowed[$extension]) || !in_array($mime, $allowed[$extension], true) || $size < 1 || $size > $limit) {
            throw ValidationException::withMessages([$type => match ($type) {
                'explanation' => 'Thuyết minh phải là PDF hợp lệ, tối đa 20 MB.',
                'video' => 'Video thuyết minh phải là MP4 hợp lệ, tối đa 500 MB.',
                'registration_letter' => 'Công văn phải là PDF hợp lệ, tối đa 50 MB.',
                default => 'Minh chứng phải là PDF, JPG, PNG hoặc video MP4 hợp lệ, tối đa 500 MB mỗi tệp.',
            }]);
        }
    }

    public static function validateTemporary(TemporaryUpload $upload, string $type): void
    {
        self::validate($type, $upload->original_name, $upload->mime_type, $upload->size);
    }

    public static function validateUploaded(UploadedFile $file, string $type): void
    {
        self::validate($type, $file->getClientOriginalName(), $file->getMimeType(), $file->getSize());
        if($type==='video')self::validateVideoMetadata($file->getRealPath());
    }

    public static function validateVideoMetadata(string $path): void
    {
        // Hosting có thể khoá proc_open (disable_functions): bỏ qua ffprobe, thời lượng/độ phân giải đã được trình duyệt kiểm tra trước khi tải lên.
        if(!function_exists('proc_open'))return;
        try {
            $probe=new Process([config('filesystems.ffprobe_binary','ffprobe'),'-v','quiet','-print_format','json','-show_format','-show_streams',$path]);
            $probe->setTimeout(20);
            $probe->run();
            if(!$probe->isSuccessful())return;
            $metadata=json_decode($probe->getOutput(),true);
            if(!is_array($metadata))return;
            $duration=(float)($metadata['format']['duration']??0);
            $stream=collect($metadata['streams']??[])->firstWhere('codec_type','video');
            $height=(int)($stream['height']??0);
            if(($duration>0&&$duration>180)||($height>0&&$height<720))throw ValidationException::withMessages(['video'=>'Video tối đa 3 phút và có độ phân giải tối thiểu 720p.']);
        } catch (\Symfony\Component\Process\Exception\ProcessFailedException|\Symfony\Component\Process\Exception\ProcessTimedOutException|\Symfony\Component\Process\Exception\RuntimeException|\Symfony\Component\Process\Exception\LogicException $exception) {
            // The probe is optional; browser metadata is checked before upload.
        }
    }

    public static function evidenceMax(Competition $competition): int
    {
        return (int) ($competition->evidence_max_files ?: 5);
    }

    public static function evidenceBytes(Competition $competition): int
    {
        return (int) ($competition->evidence_total_mb ?: 50) * self::MB;
    }
}
