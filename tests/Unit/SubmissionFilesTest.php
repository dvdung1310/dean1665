<?php

namespace Tests\Unit;

use App\Models\Competition;
use App\Support\SubmissionFiles;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubmissionFilesTest extends TestCase
{
    public function test_file_types_reject_wrong_format_or_size(): void
    {
        SubmissionFiles::validate('explanation','project.pdf','application/pdf',20*SubmissionFiles::MB);
        SubmissionFiles::validate('video','presentation.mp4','video/mp4',500*SubmissionFiles::MB);
        SubmissionFiles::validate('evidence','photo.jpg','image/jpeg',1024);
        SubmissionFiles::validate('evidence','clip.mp4','video/mp4',1024);

        foreach([
            ['explanation','project.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',1024],
            ['explanation','project.pdf','application/pdf',20*SubmissionFiles::MB+1],
            ['video','presentation.mp4','video/mp4',500*SubmissionFiles::MB+1],
            ['evidence','photo.jpg','text/plain',1024],
            ['evidence','clip.mp4','text/plain',1024],
            ['evidence','clip.avi','video/x-msvideo',1024],
            ['registration_letter','letter.docx','application/msword',1024],
        ] as [$type,$name,$mime,$size]) {
            try {
                SubmissionFiles::validate($type,$name,$mime,$size);
                $this->fail("Accepted invalid {$type}: {$name}");
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_existing_documents_keep_their_category(): void
    {
        $this->assertSame('explanation', SubmissionFiles::type((object)['name'=>'Thuyết minh - project.pdf']));
        $this->assertSame('video', SubmissionFiles::type((object)['name'=>'Video thuyết minh - demo.mp4']));
        $this->assertSame('evidence', SubmissionFiles::type((object)['name'=>'old-file.pdf']));
        $this->assertSame('video', SubmissionFiles::type((object)['name'=>'old-video.mp4','mime_type'=>'video/mp4']));
        $this->assertSame('video', SubmissionFiles::type((object)['name'=>'old-video.mp4','mime_type'=>'application/mp4']));
        $clip=(object)['name'=>'Minh chứng bổ sung - clip.mp4','mime_type'=>'video/mp4'];
        $this->assertSame('evidence', SubmissionFiles::type($clip));
        $this->assertTrue(SubmissionFiles::isVideo($clip));
        $this->assertFalse(SubmissionFiles::isVideo((object)['name'=>'Minh chứng bổ sung - a.pdf','mime_type'=>'application/pdf']));
        $this->assertSame('registration_letter', SubmissionFiles::type((object)['name'=>'Công văn đăng ký dự thi - letter.pdf']));

        $competition=new Competition(['evidence_max_files'=>7,'evidence_total_mb'=>80]);
        $this->assertSame(7,SubmissionFiles::evidenceMax($competition));
        $this->assertSame(80*SubmissionFiles::MB,SubmissionFiles::evidenceBytes($competition));
    }
}
