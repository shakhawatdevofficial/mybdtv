<?php

namespace App\Models;

use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One promotional email to all active subscribers, with its delivery progress.
 */
#[Fillable(['subject', 'body', 'button_label', 'button_url'])]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'recipients_count' => 0,
        'sent_count' => 0,
        'failed_count' => 0,
    ];
}
