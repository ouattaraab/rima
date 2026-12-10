<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Program;

class ProgramValidated extends Phase2Notification
{
    public function __construct(public readonly Program $program)
    {
    }

    protected function title(): string
    {
        return "Programme {$this->program->exercise_year} validé";
    }

    protected function body(): string
    {
        return "Le programme budgétaire de l'exercice {$this->program->exercise_year} a été validé par la DBCG. Les lignes sont désormais en cours de préparation.";
    }

    protected function actionUrl(): ?string
    {
        return url("/f01/{$this->program->id}");
    }

    protected function payload(): array
    {
        return ['program_id' => $this->program->id, 'exercise_year' => $this->program->exercise_year];
    }
}
