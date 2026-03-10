<?php

if (config('app.env') === 'local') {
    Schedule::command('telescope:prune')->hourly()->onOneServer();
}
