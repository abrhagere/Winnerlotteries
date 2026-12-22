<?php

namespace Config;

use App\Services\Customers;
use App\Services\Notices;
use App\Services\NumberShop;
use App\Services\Office;
use App\Services\Settings;
use App\Services\SmsEthiopia;
use App\Services\TicketAlerts;
use App\Services\WinnerBoard;
use CodeIgniter\Config\BaseService;

class Services extends BaseService
{
    public static function office(bool $getShared = true): Office
    {
        if ($getShared) {
            return static::getSharedInstance('office');
        }

        return new Office();
    }

    public static function numberShop(bool $getShared = true): NumberShop
    {
        if ($getShared) {
            return static::getSharedInstance('numberShop');
        }

        return new NumberShop();
    }

    public static function winnerBoard(bool $getShared = true): WinnerBoard
    {
        if ($getShared) {
            return static::getSharedInstance('winnerBoard');
        }

        return new WinnerBoard();
    }

    public static function customers(bool $getShared = true): Customers
    {
        if ($getShared) {
            return static::getSharedInstance('customers');
        }

        return new Customers();
    }

    public static function settings(bool $getShared = true): Settings
    {
        if ($getShared) {
            return static::getSharedInstance('settings');
        }

        return new Settings();
    }

    public static function smsEthiopia(bool $getShared = true): SmsEthiopia
    {
        if ($getShared) {
            return static::getSharedInstance('smsEthiopia');
        }

        return new SmsEthiopia();
    }

    public static function notices(bool $getShared = true): Notices
    {
        if ($getShared) {
            return static::getSharedInstance('notices');
        }

        return new Notices();
    }

    public static function ticketAlerts(bool $getShared = true): TicketAlerts
    {
        if ($getShared) {
            return static::getSharedInstance('ticketAlerts');
        }

        return new TicketAlerts();
    }
}
