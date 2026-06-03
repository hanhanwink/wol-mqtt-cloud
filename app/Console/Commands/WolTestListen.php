<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WolTestListen extends Command
{
    protected $signature = 'wol:test';

    protected $description = '监听UDP端口，测试WOL魔法包接收';

    public function handle()
    {
        $port = 9;

        if ($port < 1 || $port > 65535) {
            $this->error('端口号必须在1-65535之间');
            return 1;
        }

        $socket = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);

        if ($socket === false) {
            $this->error('创建socket失败: ' . socket_strerror(socket_last_error()));
            return 1;
        }

        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);

        $bindResult = socket_bind($socket, '0.0.0.0', $port);

        if (!$bindResult) {
            $this->error('绑定端口失败: ' . socket_strerror(socket_last_error($socket)));
            socket_close($socket);
            return 1;
        }

        $this->info('========================================');
        $this->info('WOL魔法包测试工具');
        $this->info('========================================');
        $this->info('监听UDP端口: ' . $port);
        $this->info('等待接收WOL魔法包...');
        $this->info('(按 Ctrl+C 退出)');
        $this->info('========================================');

        $running = true;

        pcntl_signal(SIGINT, function () use (&$running, $socket) {
            $running = false;
        });

        socket_set_nonblock($socket);

        $buffer = '';
        $remoteAddress = '';
        $remotePort = 0;

        while ($running) {
            pcntl_signal_dispatch();

            $bytesRead = socket_recvfrom($socket, $buffer, 1024, 0, $remoteAddress, $remotePort);

            if ($bytesRead !== false && $bytesRead > 0) {
                if ($this->isWolMagicPacket($buffer)) {
                    $macAddress = $this->extractMacAddress($buffer);

                    $this->newLine();
                    $this->info('[' . date('Y-m-d H:i:s') . '] 收到WOL魔法包!');
                    $this->line('源IP地址: ' . $remoteAddress);
                    $this->line('源端口: ' . $remotePort);
                    $this->line('目标MAC地址: ' . $macAddress);
                    $this->line('数据包长度: ' . $bytesRead . ' 字节');
                    $this->info('----------------------------------------');
                } else {
                    $this->newLine();
                    $this->warn('[' . date('Y-m-d H:i:s') . '] 收到非WOL数据包');
                    $this->line('源IP地址: ' . $remoteAddress);
                    $this->line('数据包长度: ' . $bytesRead . ' 字节');
                    $this->line('数据预览: ' . substr(bin2hex($buffer), 0, 32) . '...');
                    $this->info('----------------------------------------');
                }
            }

            usleep(100000);
        }

        $this->info("\n正在退出...");
        socket_close($socket);
        $this->info('已退出');

        return 0;
    }

    protected function isWolMagicPacket(string $data): bool
    {
        if (strlen($data) < 102) {
            return false;
        }

        for ($i = 0; $i < 6; $i++) {
            if (ord($data[$i]) !== 0xFF) {
                return false;
            }
        }

        $macBytes = substr($data, 6, 6);

        for ($i = 0; $i < 16; $i++) {
            $offset = 6 + $i * 6;
            $segment = substr($data, $offset, 6);

            if ($segment !== $macBytes) {
                return false;
            }
        }

        return true;
    }

    protected function extractMacAddress(string $data): string
    {
        $macBytes = substr($data, 6, 6);
        $macParts = [];

        for ($i = 0; $i < 6; $i++) {
            $macParts[] = str_pad(dechex(ord($macBytes[$i])), 2, '0', STR_PAD_LEFT);
        }

        return strtoupper(implode(':', $macParts));
    }
}
