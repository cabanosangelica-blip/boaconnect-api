<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptPrivacyNoticeRequest;
use App\Models\PrivacyNotice;
use App\Models\PrivacyNoticeAcceptance;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class PrivacyNoticeController extends Controller
{
    use ApiResponse;

    public function show()
    {
        $notice = PrivacyNotice::query()
            ->where('is_active', true)
            ->first();

        if (! $notice) {
            return $this->error(
                'Data Privacy Notice is currently unavailable.',
                [],
                404
            );
        }

        return $this->success(
            [
                'version' => $notice->version,
                'title' => $notice->title,
                'content' => $notice->content,
                'effective_at' => $notice->effective_at?->toDateString(),
            ],
            'Data Privacy Notice retrieved successfully.'
        );
    }

    public function store(AcceptPrivacyNoticeRequest $request)
    {
        $notice = PrivacyNotice::query()
            ->where('is_active', true)
            ->first();

        if (! $notice) {
            return $this->error(
                'Data Privacy Notice is currently unavailable.',
                [],
                404
            );
        }

        $data = $request->validated();

        $acceptance = PrivacyNoticeAcceptance::create([
            'privacy_notice_id' => $notice->id,
            'recipient' => $data['recipient'],
            'channel' => $data['channel'],
            'notice_version' => $notice->version,
            'notice_content_hash' => hash(
                'sha256',
                $notice->content
            ),
            'accepted_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success(
            [
                'acceptance_token' => $acceptance->acceptance_token,
                'notice_version' => $acceptance->notice_version,
                'accepted_at' => $acceptance->accepted_at,
            ],
            'Data Privacy Notice acknowledged successfully.'
        );
    }
}
