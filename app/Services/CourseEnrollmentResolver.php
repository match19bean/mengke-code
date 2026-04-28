<?php

namespace App\Services;

use App\Models\CourseBundle;

class CourseEnrollmentResolver
{
    /**
     * @param  array<int, int|string|null>  $selectedCourseIds
     * @param  array<int, int|string|null>  $selectedCourseBundleIds
     * @return array<int, int>
     */
    public function resolveCourseIds(array $selectedCourseIds, array $selectedCourseBundleIds): array
    {
        $courseIds = collect($selectedCourseIds)
            ->filter(fn (int|string|null $courseId): bool => filled($courseId))
            ->map(fn (int|string $courseId): int => (int) $courseId);

        $bundleIds = collect($selectedCourseBundleIds)
            ->filter(fn (int|string|null $bundleId): bool => filled($bundleId))
            ->map(fn (int|string $bundleId): int => (int) $bundleId)
            ->values();

        $bundleCourseIds = CourseBundle::query()
            ->whereIn('id', $bundleIds)
            ->with('courses:id')
            ->get()
            ->flatMap(fn (CourseBundle $bundle): array => $bundle->courses->pluck('id')->all())
            ->map(fn (int|string $courseId): int => (int) $courseId);

        return $courseIds
            ->merge($bundleCourseIds)
            ->unique()
            ->values()
            ->all();
    }
}
