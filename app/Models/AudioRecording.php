<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AudioRecording extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'original_file_path',
        'vocals_file_path',
        'instrumental_file_path',
        'lyrics',
        'lyrics_with_timestamps',
        'current_line_index',
        'status',
        'error_message',
        'duration',
    ];

    protected $casts = [
        'duration' => 'integer',
        'lyrics_with_timestamps' => 'array',
        'current_line_index' => 'integer',
    ];

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isProcessing(): bool
    {
        return in_array($this->status, ['transcribing', 'separating']);
    }

    public function hasInstrumental(): bool
    {
        return !empty($this->instrumental_file_path);
    }

    public function hasLyricsWithTimestamps(): bool
    {
        return !empty($this->lyrics_with_timestamps);
    }

    /**
     * Get current line based on time
     */
    public function getCurrentLine(float $time): ?array
    {
        if (!$this->lyrics_with_timestamps) {
            return null;
        }

        foreach ($this->lyrics_with_timestamps as $index => $line) {
            if ($time >= $line['start'] && $time < $line['end']) {
                return [
                    'index' => $index,
                    'text' => $line['text'],
                    'is_current' => true
                ];
            }
        }

        return null;
    }

    /**
     * Get all lines after current time
     */
    public function getUpcomingLines(float $time): array
    {
        if (!$this->lyrics_with_timestamps) {
            return [];
        }

        return array_filter($this->lyrics_with_timestamps, function ($line) use ($time) {
            return $line['start'] >= $time;
        });
    }
}
