<?php

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;

test('controller can flash toast via Toast helper and render it once after redirect', function () {
    $controller = new class extends Controller
    {
        public function store(): RedirectResponse
        {
            Toast::success('Record saved successfully.', 'Success');

            return redirect()->route('login');
        }
    };

    Route::middleware('web')->post('/_test/toast-helper', [$controller::class, 'store']);

    $response = $this->post('/_test/toast-helper');

    $response
        ->assertRedirect(route('login'))
        ->assertSessionHas('toasts', [
            [
                'text' => 'Record saved successfully.',
                'duration' => 5000,
                'heading' => 'Success',
                'variant' => 'success',
            ],
        ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-toast-notifications', false)
        ->assertSee('Record saved successfully.')
        ->assertSee('Success');

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('data-toast-notifications', false)
        ->assertDontSee('Record saved successfully.');
});

test('controller can attach toast to redirect response using withToast macro', function () {
    $controller = new class extends Controller
    {
        public function store(): RedirectResponse
        {
            return redirect()->route('login')->withToast(
                text: 'Please check your input.',
                heading: 'Heads up',
                duration: 8000,
                variant: 'warning',
                position: 'top end',
            );
        }
    };

    Route::middleware('web')->post('/_test/toast-macro', [$controller::class, 'store']);

    $this->followingRedirects()
        ->post('/_test/toast-macro')
        ->assertOk()
        ->assertSee('data-toast-notifications', false)
        ->assertSee('Please check your input.')
        ->assertSee('Heads up')
        ->assertSee('warning')
        ->assertSee('8000')
        ->assertSee('top end');
});

test('Toast helper supports all variants and queues multiple toasts in order', function () {
    Toast::success('Success message');
    Toast::danger('Danger message');
    Toast::error('Error message');
    Toast::warning('Warning message');
    Toast::info('Info message');

    $payloads = Toast::pullFromSession();

    expect($payloads)->toBe([
        ['text' => 'Success message', 'duration' => 5000, 'variant' => 'success'],
        ['text' => 'Danger message', 'duration' => 5000, 'variant' => 'danger'],
        ['text' => 'Error message', 'duration' => 5000, 'variant' => 'danger'],
        ['text' => 'Warning message', 'duration' => 5000, 'variant' => 'warning'],
        ['text' => 'Info message', 'duration' => 5000, 'variant' => 'info'],
    ]);

    expect(Toast::pullFromSession())->toBe([]);
});

test('toast notifications component normalizes session toast and standard flash keys', function () {
    session()->flash('toast', ['message' => 'Custom message', 'variant' => 'info', 'duration' => 0]);
    session()->flash('success', 'Created');
    session()->flash('error', 'Failed');
    session()->flash('warning', 'Careful');
    session()->flash('info', 'Notice');

    $rendered = Blade::render('<x-toast-notifications />');

    expect($rendered)
        ->toContain('data-toast-notifications')
        ->toContain('Custom message')
        ->toContain('Created')
        ->toContain('Failed')
        ->toContain('Careful')
        ->toContain('Notice')
        ->and(session()->has('toast'))->toBeFalse()
        ->and(session()->has('success'))->toBeFalse()
        ->and(session()->has('error'))->toBeFalse()
        ->and(session()->has('warning'))->toBeFalse()
        ->and(session()->has('info'))->toBeFalse();
});

test('toast notifications component safely escapes html and script tags', function () {
    Toast::danger('</script><script>alert(1)</script>');

    $rendered = Blade::render('<x-toast-notifications />');

    expect($rendered)
        ->toContain('data-toast-notifications')
        ->not->toContain('</script><script>alert(1)</script>');
});

test('Toast helper dispatches Livewire event inside Livewire requests and supports explicit session flash', function () {
    $component = new class extends Component
    {
        public function notify(): void
        {
            Toast::success('Livewire notification', 'Updated');
        }

        public function notifyAndRedirect(): RedirectResponse
        {
            Toast::flash('Redirect notification', variant: 'info');

            return redirect()->route('login');
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };

    Livewire::test($component::class)
        ->call('notify')
        ->assertDispatched('toast-show', duration: 5000, slots: [
            'text' => 'Livewire notification',
            'heading' => 'Updated',
        ], dataset: [
            'variant' => 'success',
        ]);

    expect(session()->has(Toast::SESSION_KEY))->toBeFalse();

    Livewire::test($component::class)
        ->call('notifyAndRedirect')
        ->assertRedirect(route('login'))
        ->assertNotDispatched('toast-show')
        ->assertSessionHas(Toast::SESSION_KEY, [
            [
                'text' => 'Redirect notification',
                'duration' => 5000,
                'variant' => 'info',
            ],
        ]);
});

test('authenticated app layout renders flashed backend toast notifications', function () {
    $user = User::factory()->create();

    Toast::info('Welcome back to the helpdesk.');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-toast-notifications', false)
        ->assertSee('Welcome back to the helpdesk.');
});
