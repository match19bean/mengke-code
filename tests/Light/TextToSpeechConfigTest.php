<?php

it('has default metrics schedule configuration', function () {
    expect(config('text-to-speech.metrics.daily_time'))->toBe('01:15');
    expect(config('text-to-speech.metrics.timezone'))->toBeNull();
});
