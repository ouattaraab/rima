<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| F17 - Alertes programmees du flux d'incorporation
|--------------------------------------------------------------------------
| Execution quotidienne a 07:00 (Africa/Abidjan). La commande calcule les 4
| alertes (budget, reception en retard, fin credit-bail J-30, immatriculation
| provisoire en attente) et les ecrit dans la table `notifications`.
*/
Schedule::command('alerts:incorporation')
    ->dailyAt('07:00')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();

/*
|--------------------------------------------------------------------------
| F01 - Alerte commande non engagee (J-X parametrable, defaut 90 jours)
|--------------------------------------------------------------------------
*/
Schedule::command('alerts:program-unengaged')
    ->dailyAt('07:00')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();

/*
|--------------------------------------------------------------------------
| F42 - Transitions quotidiennes des valeurs référentielles
|--------------------------------------------------------------------------
| RG-F42-06 : scheduled → active à la date d'effet, active → expired à la
| date de fin d'effet. Exécuté chaque jour à 00:05 pour que les contrôles
| de la journée s'appuient sur la bonne valeur en vigueur.
*/
Schedule::command('f42:apply-transitions')
    ->dailyAt('00:05')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();

/*
|--------------------------------------------------------------------------
| F42 - Alertes CT-F42-11 et CT-F42-12
|--------------------------------------------------------------------------
| Paramètre obligatoire sans valeur en vigueur / fin d'effet proche sans
| version suivante. Admin et propriétaire métier notifiés.
*/
Schedule::command('f42:missing-mandatory-alert')
    ->dailyAt('07:10')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('f42:ending-soon-alert --days=30')
    ->dailyAt('07:15')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();
