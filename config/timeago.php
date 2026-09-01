<?php

declare(strict_types=1);

function Daysdiference(string $date): int
{
    $hoy = date('Y-m-d');

    $date_dia = (int) substr($date, 8, 2);
    $date_mes = (int) substr($date, 5, 2);
    $date_ano = (int) substr($date, 0, 4);

    $now_dia = (int) substr($hoy, 8, 2);
    $now_mes = (int) substr($hoy, 5, 2);
    $now_ano = (int) substr($hoy, 0, 4);

    $timestamp1 = mktime(0, 0, 0, $date_mes, $date_dia, $date_ano);
    $timestamp2 = mktime(4, 12, 0, $now_mes, $now_dia, $now_ano);

    $segundos_diferencia = $timestamp1 - $timestamp2;
    $dias_diferencia = $segundos_diferencia / (60 * 60 * 24);
    $dias_diferencia = abs($dias_diferencia);
    $dias_diferencia = (int) floor($dias_diferencia);

    return $dias_diferencia;
}

function Monthsdiference(string $date): int
{
    $now = date('Y-m-d');
    $fechainicial = new DateTime($date);
    $fechafinal = new DateTime($now);

    if ($fechafinal > $fechainicial) {
        return 0;
    }

    $diferencia = $fechainicial->diff($fechafinal);
    $meses = ($diferencia->y * 12) + $diferencia->m;
    return $meses;
}

function timeAgo(int $time_ago): string
{
    $cur_time = time();
    $time_elapsed = $cur_time - $time_ago;
    $seconds = $time_elapsed;
    $minutes = (int) round($time_elapsed / 60);
    $hours = (int) round($time_elapsed / 3600);
    $days = (int) round($time_elapsed / 86400);
    $weeks = (int) round($time_elapsed / 604800);
    $months = (int) round($time_elapsed / 2600640);
    $years = (int) round($time_elapsed / 31207680);

    if ($seconds <= 60) {
        return "hace $seconds segundos";
    }

    if ($minutes <= 60) {
        return $minutes === 1 ? 'hace un minuto' : "$minutes minutes ago";
    }

    if ($hours <= 24) {
        return $hours === 1 ? 'hace una hora' : "hace $hours horas";
    }

    if ($days <= 7) {
        return $days === 1 ? 'ayer' : "hace $days dias";
    }

    if ($weeks <= 4.3) {
        return $weeks === 1 ? 'hace una semana' : "hace $weeks semanas";
    }

    if ($months <= 12) {
        return $months === 1 ? 'hace un mes' : "hace $months meses";
    }

    return $years === 1 ? 'hace un año' : "hace $years años";
}