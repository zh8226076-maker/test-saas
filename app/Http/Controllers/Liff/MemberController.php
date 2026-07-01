<?php

namespace App\Http\Controllers\Liff;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotMemberRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MemberController extends Controller
{
    public function __construct(protected BotMemberRepository $botMemberRepository) {}

    public function consumption_mode(Request $request)
    {
        return Inertia::render('Liff/Member/ConsumptionMode');
    }

    public function social_platform(Request $request)
    {
        return Inertia::render('Liff/Member/SocialPlatform');
    }

    public function apply_membership(Request $request)
    {
        return Inertia::render('Liff/Member/ApplyMembership');
    }

    public function apply_progress(Request $request)
    {
        return Inertia::render('Liff/Member/ApplyProgress');
    }

    public function membership_terms(Request $request)
    {
        return Inertia::render('Liff/Member/MembershipTerms');
    }

    public function common_questions(Request $request)
    {
        return Inertia::render('Liff/Member/CommonQuestions');
    }

    public function activities(Request $request)
    {
        return Inertia::render('Liff/Member/Activities');
    }

    public function transportation_info(Request $request)
    {
        return Inertia::render('Liff/Member/TransportationInfo');
    }
}
