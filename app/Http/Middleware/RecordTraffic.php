<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordTraffic
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (app()->environment('preview') || ! $request->isMethod('GET') || ! $response->isOk() || $request->prefetch()
            || $request->user()?->is_admin) {
            return $response;
        }

        // Keep visitor data in the existing session. Persist only daily totals.
        try {
            $now = now('Asia/Jakarta');
            $last = $request->session()->get('traffic.last_activity');
            $visit = (int) ($last === null || $now->timestamp - $last >= 1800);
            $page = $request->routeIs('projects.show')
                ? 'project:'.$request->attributes->get('traffic_project_id')
                : $request->route()->getName();

            DB::table('daily_traffic')->upsert([
                'day' => $now->toDateString(),
                'page' => $page,
                'views' => 1,
                'visits' => $visit,
            ], ['day', 'page'], [
                'views' => DB::raw('views + 1'),
                'visits' => DB::raw('visits + '.$visit),
            ]);
            $request->session()->put('traffic.last_activity', $now->timestamp);
        } catch (Throwable $error) {
            // A reporting failure should not interrupt a public page.
            report($error);
        }

        return $response;
    }
}
