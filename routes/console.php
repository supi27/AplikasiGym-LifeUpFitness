<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('member:cek-masa-aktif')->dailyAt('00:05');
Schedule::command('pengumuman:arsipkan')->dailyAt('00:10');
Schedule::command('pendaftaran:bersihkan')->everyFifteenMinutes();
