<?php

namespace App\Mail;

use App\Models\{Competition, ProjectReviewEvent};
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Thông báo cho đơn vị: kết quả thẩm định hoặc chuyển lĩnh vực của dự án. */
class ProjectReviewNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Competition $competition, public object $project, public ProjectReviewEvent $event) {}

    public function build(): self
    {
        $subject = $this->event->action === 'category'
            ? 'Thông báo chuyển lĩnh vực dự án '.$this->project->code
            : 'Kết quả thẩm định hồ sơ '.$this->project->code.': '.(\App\Models\ProjectReview::DECISIONS[$this->event->decision] ?? '');

        return $this->subject($subject)->view('emails.project-review');
    }
}
