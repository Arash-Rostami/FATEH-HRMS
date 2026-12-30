<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Form\SubmissionProjection;
use App\Support\FormAccessPolicy;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormFeedController extends Controller
{
    public function __invoke(Request $request, int $form, SubmissionProjection $projection): StreamedResponse
    {
        $token = PersonalAccessToken::findToken((string) $request->bearerToken());

        abort_unless($token?->expires_at?->isFuture(), 401);
        abort_unless(
            in_array(FormAccessPolicy::feedAbility($form), $token->abilities ?? [], true)
            && $token->tokenable instanceof User
            && FormAccessPolicy::canExport($token->tokenable),
            403,
        );

        $table = $request->query('table');
        $root = is_array($table) ? null : $projection->root($form);
        $dataset = $root ? $projection->dataset($root, $table) : null;

        abort_if($dataset === null, 404);

        $csv = $request->query('format') === 'csv';

        return response()->stream(
            fn() => $csv ? $projection->csv($dataset) : $projection->json($dataset),
            200,
            [
                'Content-Type' => $csv ? 'text/csv; charset=UTF-8' : 'application/json',
                'Cache-Control' => 'no-store, private',
            ],
        );
    }
}
