<?php

namespace App\Console\Commands;

use App\Models\WolDevice;
use App\Services\BemfaMqttService;
use App\Services\WolService;
use Illuminate\Console\Command;
use PhpMqtt\Client\Facades\MQTT;

class BemfaMqttListen extends Command
{
    protected $signature = 'bemfa:listen';

    protected $description = '监听巴法云MQTT消息，收到ON指令时发送WOL魔法包唤醒设备';

    protected WolService $wolService;

    public function __construct(WolService $wolService)
    {
        parent::__construct();
        $this->wolService = $wolService;
    }

    public function handle()
    {

        $mqtt = MQTT::connection();


        $wolDevices = WolDevice::where('status', true)->get();
        if ($wolDevices->isEmpty()) {
            $this->info('没有需要监听的设备');
            return;
        }


        foreach ($wolDevices as $wolDevice) {
            $mqtt->subscribe($wolDevice->bemfa_topic, function ($topic, $message) use ($wolDevice) {
                switch (strtolower(trim($message))) {
                    case 'on':
                        $this->info("收到ON指令，正在唤醒设备..." . $wolDevice->name . ' ' . $wolDevice->mac_address . ' ' . $wolDevice->broadcast_address);
                        $this->wolService->wake($wolDevice->mac_address, $wolDevice->broadcast_address);

                        break;
                    default:
                        $this->info("收到非ON指令，忽略消息: $message");
                        return;
                }
            });
        }

        $mqtt->loop();








        $this->info('连接成功');

        if (!$this->bemfaMqttService->subscribe($topic)) {
            $this->error('订阅主题失败');
            $this->bemfaMqttService->disconnect();
            return 1;
        }

        $this->info('已订阅主题: ' . $topic);
        $this->info('等待MQTT消息... (按 Ctrl+C 退出)');
        $this->info('----------------------------------------');

        pcntl_signal(SIGINT, function () {
            $this->info("\n正在断开连接...");
            $this->bemfaMqttService->disconnect();
            $this->info('已退出');
            exit(0);
        });

        try {
            $this->bemfaMqttService->listen();
        } catch (\Exception $e) {
            $this->error('监听过程中发生错误: ' . $e->getMessage());
            $this->bemfaMqttService->disconnect();
            return 1;
        }

        return 0;
    }
}
