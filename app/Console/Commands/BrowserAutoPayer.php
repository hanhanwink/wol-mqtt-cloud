<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Facades\Log;
use Throwable;

class BrowserAutoPayer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'browser:auto-payer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automate browser with cookies and click button when it appears, then confirm popup';



    protected $successButtonText = '确认成功';

    protected $failedButtonText = '确认失败';
    protected $acceptButtonText = '确认查看';

    /**
     * Execute the console command.
     */
    public function handle()
    {


        $env = $this->option('env');
        if ($env == 'dev') {

            $url = 'http://pay.test/admin/company-payer/user/withdrawal-request-queue';
        } else {
            $url = 'https://develop.pay.nexstar.mobi/admin/company-payer/user/withdrawal-request-queue';
        }



        $interval = 5;

        // Add cookies here
        $cookies = [
            // [
            //     'name' => '__LANGUAGE__',
            //     'value' => 'zh-CN',
            //     'path' => '/',
            //     'secure' => true,
            //     'httpOnly' => false
            // ],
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
            $driver->findElement(WebDriverBy::name('username'))->sendKeys('daifu_xianghua');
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
                $driver->findElement(WebDriverBy::xpath("//div[@id='withdrawalQueue']"));
                $this->info('Login successful!');
            } catch (\Exception $e) {
                $this->error('Login failed: ' . $e->getMessage());
                return 1;
            }

            // Loop to check for buttons
            while (1) {
                // Process Accept buttons (查看卡密)
                $this->info('Checking for Accept buttons...');
                list($acceptButtons, $successButtons, ) = $this->groupedButtons($driver);
                $this->handleAcceptButton($acceptButtons);

                // Process Success buttons (处理成功)
                $this->info('Checking for Success buttons...');
                $this->handleSuccessButtons($driver, $successButtons);

                // Wait for specified interval
                for ($i = 0; $i < $interval; $i++) {
                    // Check for signals every second
                    pcntl_signal_dispatch();
                    sleep(1);
                }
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
            "//div[@id='withdrawalQueue']//table//tbody//button"
        ));

        $acceptButtons = [];
        $successButtons = [];
        $failedButtons = [];

        foreach ($buttons as $button) {
            try {
                $buttonText = $button->getText();
                if ($buttonText == $this->acceptButtonText) {
                    $acceptButtons[] = $button;
                } elseif ($buttonText == $this->successButtonText) {
                    $successButtons[] = $button;
                } elseif ($buttonText == $this->failedButtonText) {
                    $failedButtons[] = $button;
                }
            } catch (\Facebook\WebDriver\Exception\StaleElementReferenceException $e) {
                continue;
            }
        }

        return [$acceptButtons, $successButtons, $failedButtons];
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

            try {
                $this->info('Click Success Button');
                $button->click();
                $this->info('Waiting for confirmation popup...');
                sleep(1); // Give time for the popup to appear

                // Upload image to form
                $this->uploadImage($driver);

                // Find and click the confirm button
                try {
                    $this->checkDialog($driver);
                    $this->checkSwalConfirmButton($driver);
                    $successCount++;
                    sleep(2);
                } catch (Throwable $confirmException) {
                    $this->info('No confirm button found or error clicking confirm: ' . $confirmException->getMessage());
                }
            } catch (Throwable $e) {
                $this->error('处理成功发生异常' . $e->getMessage());
                continue;
            }
        }
    }

    /**
     * Upload image to form
     *
     * @param RemoteWebDriver $driver
     */
    protected function uploadImage(RemoteWebDriver $driver)
    {
        try {

            // Generate a random image instead of screenshot
            $imagePath = $this->generateRandomImage();
            $this->info('Random image generated: ' . $imagePath);

            // Get the el-upload component
            $uploadComponent = $driver->findElement(WebDriverBy::xpath(
                '//div[contains(@aria-label,"确认处理成功")]//div[contains(@class, "uploader_section")]'
            ));

            // Click on the upload component to open the file dialog
            $uploadComponent->click();
            sleep(1);

            // Find the file input element
            $fileInput = $driver->findElement(WebDriverBy::xpath(
                '//input[@type="file"][contains(@class, "el-upload__input")]'
            ));

            // Upload the file
            $fileInput->sendKeys($imagePath);
            $this->info('Image uploaded successfully: ' . $imagePath);

            // Wait for upload to complete
            sleep(3);

            // Clean up the temporary image file
            if (file_exists($imagePath)) {
                unlink($imagePath);
                $this->info('Temporary image file deleted: ' . $imagePath);
            }
        } catch (Throwable $e) {
            $this->error('Error uploading image: ' . $e->getMessage());
        }
    }

    /**
     * Generate a random image
     *
     * @return string Path to the generated image
     */
    protected function generateRandomImage()
    {
        // Generate unique filename
        $imagePath = storage_path('app/random_image_' . time() . '_' . uniqid() . '.png');

        // Create a simple random image
        $width = 200;
        $height = 200;

        // Create image resource
        $image = imagecreate($width, $height);

        // Generate random background color
        $bgColor = imagecolorallocate($image, rand(0, 255), rand(0, 255), rand(0, 255));

        // Fill background
        imagefill($image, 0, 0, $bgColor);

        // Add some random lines
        for ($i = 0; $i < 10; $i++) {
            $lineColor = imagecolorallocate($image, rand(0, 255), rand(0, 255), rand(0, 255));
            imageline($image, rand(0, $width), rand(0, $height), rand(0, $width), rand(0, $height), $lineColor);
        }

        // Add random text (timestamp and random number)
        $textColor = imagecolorallocate($image, rand(0, 255), rand(0, 255), rand(0, 255));
        $text = time() . '-' . rand(1000, 9999);
        imagestring($image, 5, 10, 10, $text, $textColor);

        // Save image
        imagepng($image, $imagePath);

        // Free image resource
        imagedestroy($image);

        return $imagePath;
    }

    protected function checkDialog($driver)
    {
        try {

            $confirmButton = $driver->findElement(WebDriverBy::xpath(
                "//div[contains(@aria-label,'确认处理成功')]//button[contains(@class, 'el-button--primary')]"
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
