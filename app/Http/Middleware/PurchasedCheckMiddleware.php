<?php

namespace App\Http\Middleware;

use App\Models\Course;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PurchasedCheckMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $course = $request->route('course');

        if (! $course instanceof Course) {
            $courseId = $request->input('courseId') ?? $request->courseId;

            if ($courseId) {
                $course = Course::valid()->find($courseId);
            }
        }

        if (! $course instanceof Course) {
            abort(404, '課程不存在');
        }

        $product = $course->product;

        if (! $product) {
            abort(404, '課程尚未綁定商品');
        }

        $user = auth()->user();

        if (! $user) {
            abort(403, '尚未登入');
        }

        if (! $user->hasPurchasedProduct($product)) {
            abort(403, '您尚未購買此商品');
        }

        return $next($request);
    }
}
