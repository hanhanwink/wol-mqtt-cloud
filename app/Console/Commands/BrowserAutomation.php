<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Facades\Log;
use Throwable;

class BrowserAutomation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'browser:auto-buyer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automate browser with cookies and click button when it appears, then confirm popup';



    protected $successButtonText = '处理成功';
    protected $acceptButtonText = '查看卡密';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $env = $this->option('env');
        if ($env == 'dev') {

            $url = 'http://card.test/admin/company/buyer/user/order-card-queues';

        } else {
            $url = 'https://develop.buy-merchants.nexstar.mobi/admin/company/buyer/user/order-card-queues';
            // $url = 'https://staging.buy-merchants.nexstar.mobi/admin/company/buyer/user/order-card-queues';

        }




        $interval = 5;

        // Add cookies here
        $cookies = [
            [
                'name' => '__LANGUAGE__',
                'value' => 'zh-CN',
                'path' => '/',
                'secure' => true,
                'httpOnly' => false
            ],
            // Add more cookies here
        ];

        $driver = null;

        // Register signal handler for Ctrl+C
        pcntl_signal(SIGINT, function () use (&$driver) {
            echo "\nReceived Ctrl+C, shutting down...\n";
            if ($driver) {
                try {
                    echo "Closing browser...\n";
                    $driver->quit();
                    echo "Browser closed successfully\n";
                } catch (\Exception $e) {
                    echo "Error closing browser: " . $e->getMessage() . "\n";
                }
            }
            exit(0);
        });

        try {
            $this->info('Starting browser automation...');

            // Create Chrome options to disable audio
            $chromeOptions = new \Facebook\WebDriver\Chrome\ChromeOptions();
            $chromeOptions->addArguments(['--mute-audio']);

            // Start WebDriver with Chrome options
            $capabilities = DesiredCapabilities::chrome();
            $capabilities->setCapability(\Facebook\WebDriver\Chrome\ChromeOptions::CAPABILITY, $chromeOptions);
            $driver = RemoteWebDriver::create('http://localhost:4444/', $capabilities);

            // Navigate to the URL
            $driver->get($url);

            // Add cookies
            $this->info('Adding cookies...');
            foreach ($cookies as $cookie) {
                try {
                    $driver->manage()->addCookie($cookie);
                    $this->info('Added cookie: ' . $cookie['name']);
                } catch (\Exception $e) {
                    $this->info('Error adding cookie ' . $cookie['name'] . ': ' . $e->getMessage());
                }
            }

            // Refresh the page to apply cookies
            $driver->navigate()->refresh();
            sleep(1);

            // Login - fill in username and password, but wait for manual login
            $this->info('Logging in...');
            $driver->findElement(WebDriverBy::name('username'))->sendKeys('shou_xianghua');
            $driver->findElement(WebDriverBy::name('password'))->sendKeys('admin');

            // Prompt user to manually complete login (including CAPTCHA)
            $this->info('Please manually complete the login process in the browser:');
            $this->info('1. Enter the CAPTCHA if required');
            $this->info('2. Click the login button');
            $this->info('3. Wait for the page to load completely');
            $this->info('Press Enter when login is complete...');

            // Wait for user input
            fgets(STDIN);

            // Check if login was successful by looking for a logout button or other post-login element
            try {
                // Try to find an element that only appears after login
                $driver->findElement(WebDriverBy::xpath("//div[@id='cardQueue']"));
                $this->info('Login successful!');
            } catch (\Exception $e) {
                $this->error('Login failed: ' . $e->getMessage());
                return 1;
            }

            // Loop to check for buttons in both tabs
            while (1) {
                sleep($interval);
                // Process Accept buttons (查看卡密)
                $this->info('Checking for Accept buttons...');

                list($acceptButtons, $successButtons) = $this->groupedButtons($driver);
                $this->handleAcceptButton($acceptButtons);

                // Process Success buttons (处理成功)
                $this->info('Checking for Success buttons...');
                $this->handleSuccessButtons($driver, $successButtons);
            }
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        } finally {
            // Always close the browser, even if an exception occurs
            if ($driver) {
                try {
                    $this->info('Closing browser...');
                    $driver->quit();
                    $this->info('Browser closed successfully');
                } catch (\Exception $e) {
                    $this->info('Error closing browser: ' . $e->getMessage());
                }
            }
        }

        return 0;
    }


    protected function groupedButtons(RemoteWebDriver $driver)
    {
        $buttons = $driver->findElements(WebDriverBy::xpath(
            "//div[@id='cardQueue']//table//tbody//button"
        ));

        $acceptButtons = [];
        $successButtons = [];

        foreach ($buttons as $button) {
            try {
                $buttonText = $button->getText();
                if ($buttonText == $this->acceptButtonText) {
                    $acceptButtons[] = $button;
                } elseif ($buttonText == $this->successButtonText) {
                    $successButtons[] = $button;
                }
            } catch (\Facebook\WebDriver\Exception\StaleElementReferenceException $e) {
                continue;
            }
        }

        return [$acceptButtons, $successButtons];
    }

    protected function handleAcceptButton(array $acceptButtons)
    {
        $this->info('Found ' . count($acceptButtons) . ' Accept buttons (查看卡密)');
        if (count($acceptButtons) == 0) {
            $this->info('No Accept buttons (查看卡密) found');
            return;
        }
        foreach ($acceptButtons as $button) {
            try {
                $this->info('Click Accept Button');
                $button->click();
            } catch (Throwable $e) {
                Log::error($e);
                $this->error('查看卡密发生异常' . $e->getMessage());
                continue;
            }
        }
    }

    /**
     * Handle Success buttons (处理成功)
     *
     * @param array $successButtons
     */
    protected function handleSuccessButtons(RemoteWebDriver $driver, array $successButtons)
    {
        $this->info('Found ' . count($successButtons) . ' Success buttons (处理成功)');
        if (count($successButtons) == 0) {
            $this->info('No Success buttons (处理成功) found');
            return;
        }

        $successCount = 0;
        foreach ($successButtons as $button) {

            if ($successCount >= 30) {
                break;
            }

            $this->checkSwalConfirmButton($driver);
            $this->checkDialog($driver);
            $this->checkDialogConfirmButton($driver);

            try {
                $this->info('Click Success Button');
                $button->click();
                $this->info('Waiting for confirmation popup...');
                sleep(1); // Give time for the popup to appear

                // Find and click the confirm button
                try {
                    $this->checkDialog($driver);
                    $this->checkDialogConfirmButton($driver);
                    $this->checkSwalConfirmButton($driver);
                    $successCount++;
                } catch (Throwable $confirmException) {
                    $this->info('No confirm button found or error clicking confirm: ' . $confirmException->getMessage());
                }
            } catch (Throwable $e) {
                $this->error('处理成功发生异常' . $e->getMessage());
                continue;
            }
        }
    }

    protected function checkDialog($driver)
    {
        try {

            $confirmButtons = $driver->findElements(WebDriverBy::xpath(
                "//div[@id='done_confirm_dialog']//form//button[contains(@class, 'el-button--primary')]"
            ));
            foreach ($confirmButtons as $confirmButton) {
                try {
                    $confirmButton->click();
                } catch (Throwable $e) {
                    $this->error("click dialog confirm got error " . $e->getMessage());
                }

            }
        } catch (Throwable $e) {
            $this->error("click dialog confirm got error " . $e->getMessage());
        }
    }


    protected function checkDialogConfirmButton($driver)
    {
        try {

            $confirmButton = $driver->findElement(WebDriverBy::xpath(
                "//div[contains(@class, 'el-popover el-popper')]//button[contains(@class, 'el-button--primary')]"
            ));
            if ($confirmButton) {
                $confirmButton->click();
            }
        } catch (Throwable $e) {
            $this->error("click dialog confirm got error " . $e->getMessage());
        }
    }



    protected function checkSwalConfirmButton(RemoteWebDriver $driver)
    {
        try {
            $swalConfirmButton = $driver->findElement(WebDriverBy::xpath(
                "//div[contains(@class, 'swal2-container')]//div[contains(@class, 'swal2-actions')]//button[contains(@class, 'swal2-confirm')]"
            ));
            if ($swalConfirmButton) {
                $swalConfirmButton->click();
            }
        } catch (Throwable $e) {
            $this->error("click swal confirm button got error " . $e->getMessage());
        }
    }
}
