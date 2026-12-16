<?php

use Illuminate\Support\Facades\Schedule;

// Guarda a cada 5 minutos uma foto da vazão e do tempo dos jobs, para a aba Metrics do Horizon.
Schedule::command('horizon:snapshot')->everyFiveMinutes();
