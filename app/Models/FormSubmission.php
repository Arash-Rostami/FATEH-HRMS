<?php

namespace App\Models;

use App\Enums\FormSubmissionStatus;
use App\Models\Concerns\HasFormSubmissionApproval;
use App\Models\Concerns\HasFormSubmissionFlow;
use App\Models\Concerns\HasJalaliAdminLabels;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasFormSubmissionHooks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormSubmission extends Model
{
    use HasUser,
        HasFormSubmissionFlow,
        HasFormSubmissionApproval,
        HasJalaliAdminLabels,
        HasFormSubmissionHooks;

    public const NUDGE_KEY = 'forms-controller:nudge';

    protected $fillable = [
        'form_id',
        'revision_id',
        'user_id',
        'department_id',
        'status',
        'slot_key',
        'series_key',
        'report_date',
        'awaiting',
        'answers',
        'carry_state',
        'history',
        'lock_version',
        'submitted_at',
        'decided_at',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'revision_id');
    }

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status' => FormSubmissionStatus::class,
            'report_date' => 'date',
            'awaiting' => 'array',
            'answers' => 'array',
            'carry_state' => 'array',
            'history' => 'array',
            'lock_version' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
