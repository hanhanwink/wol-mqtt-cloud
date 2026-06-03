<?php

namespace App\Services;

class WolService
{

    const WOL_PORT = 9;


    public function __construct() {}

    public function wake(string $macAddress, string $broadcastAddress): bool
    {
        $macAddress = $this->cleanMacAddress($macAddress);

        if (!$this->validateMacAddress($macAddress)) {
            return false;
        }

        $packet = $this->buildMagicPacket($macAddress);

        return $this->sendPacket($packet, $broadcastAddress);
    }

    protected function cleanMacAddress(string $macAddress): string
    {
        return str_replace([':', '-', '.'], '', strtoupper(trim($macAddress)));
    }

    protected function validateMacAddress(string $macAddress): bool
    {
        return preg_match('/^[0-9A-F]{12}$/', $macAddress) === 1;
    }

    protected function buildMagicPacket(string $macAddress): string
    {
        $macBytes = pack('H*', $macAddress);

        $packet = str_repeat(chr(0xFF), 6);

        for ($i = 0; $i < 16; $i++) {
            $packet .= $macBytes;
        }

        return $packet;
    }

    protected function sendPacket(string $packet, string $broadcastAddress): bool
    {
        try {
            $socket = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);

            if ($socket === false) {
                return false;
            }

            socket_set_option($socket, SOL_SOCKET, SO_BROADCAST, 1);

            $result = socket_sendto($socket, $packet, strlen($packet), 0, $broadcastAddress, self::WOL_PORT);

            socket_close($socket);

            return $result !== false;
        } catch (\Exception $e) {
            return false;
        }
    }
}
