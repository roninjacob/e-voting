<?php

namespace Tests\Feature;

use App\Mail\RegistrationEmailOtp;
use App\Models\Block;
use App\Models\User;
use Database\Seeders\BlockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailOtpRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_details_are_requested_before_email_verification(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('register.store'))
            ->assertSee('id="regForm"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('id="otpField"', false);

        $this->seed(BlockSeeder::class);
        Mail::fake();

        $this->post(route('register.store'), [
            'name' => 'Student Missing Block',
            'email' => 'unverified@g.batstate-u.edu.ph',
            'year_level' => 1,
            'semester' => 1,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('block_id');

        $this->assertDatabaseMissing('users', ['email' => 'unverified@g.batstate-u.edu.ph']);
        Mail::assertNothingSent();
    }

    public function test_otp_is_emailed_and_account_is_created_only_after_successful_verification(): void
    {
        $this->seed(BlockSeeder::class);
        Mail::fake();
        $email = 'student@g.batstate-u.edu.ph';
        $block = Block::query()->where([
            'year_level' => 2,
            'semester' => 2,
            'track' => null,
        ])->firstOrFail();

        $this->post(route('register.store'), [
            'name' => 'Verified Student',
            'student_id' => '2474066',
            'email' => $email,
            'year_level' => 2,
            'semester' => 2,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('register'))
            ->assertSessionHas('otp_sent');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('id="otpField"', false)
            ->assertSee($email)
            ->assertDontSee('id="regForm"', false);

        $this->assertDatabaseMissing('users', ['email' => $email]);
        $code = null;
        Mail::assertSent(RegistrationEmailOtp::class, function (RegistrationEmailOtp $mail) use ($email, &$code): bool {
            $code = $mail->code;
            $mail->assertSeeInHtml($code);

            return $mail->hasTo($email);
        });
        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->post(route('register.otp.verify'), ['otp' => $code === '000000' ? '000001' : '000000'])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('otp');
        $this->assertDatabaseMissing('users', ['email' => $email]);

        $this->post(route('register.otp.verify'), ['otp' => $code])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->post(route('register.otp.verify'), ['otp' => $code])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('otp');

        $user = User::query()->where('email', $email)->firstOrFail();
        $this->assertSame('24-74066', $user->student_id);
        $this->assertSame($block->id, $user->block_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->is_verified);
        $this->assertGuest();
    }

    public function test_expired_otp_cannot_be_used_to_create_an_account(): void
    {
        Mail::fake();
        $email = 'expired@g.batstate-u.edu.ph';
        $this->seed(BlockSeeder::class);
        $block = Block::query()->where([
            'year_level' => 1,
            'semester' => 1,
            'track' => null,
        ])->firstOrFail();

        $this->post(route('register.store'), [
            'name' => 'Expired Student',
            'student_id' => '23-10002',
            'email' => $email,
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register'));

        $code = Mail::sent(RegistrationEmailOtp::class)->sole()->code;

        $this->travel(11)->minutes(function () use ($code): void {
            $this->post(route('register.otp.verify'), ['otp' => $code])
                ->assertRedirect(route('register'))
                ->assertSessionHasErrors('otp');
        });

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_registered_email_cannot_start_registration_or_request_an_otp(): void
    {
        Mail::fake();
        $this->seed(BlockSeeder::class);
        User::factory()->create(['email' => 'existing@g.batstate-u.edu.ph']);
        $block = Block::query()->where([
            'year_level' => 1,
            'semester' => 1,
            'track' => null,
        ])->firstOrFail();

        $this->post(route('register.store'), [
            'name' => 'Existing Student',
            'student_id' => '23-10003',
            'email' => 'existing@g.batstate-u.edu.ph',
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_non_batstate_email_cannot_register_or_request_an_otp(): void
    {
        Mail::fake();
        $this->seed(BlockSeeder::class);
        $block = Block::query()->where(['year_level' => 1, 'semester' => 1, 'track' => null])->firstOrFail();

        $this->post(route('register.store'), [
            'name' => 'Outside Student',
            'student_id' => '23-10004',
            'email' => 'student@gmail.com',
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'student@gmail.com']);
        Mail::assertNothingSent();
    }

    public function test_registration_reports_email_delivery_failure_and_does_not_claim_code_was_sent(): void
    {
        $this->seed(BlockSeeder::class);
        $block = Block::query()->where(['year_level' => 1, 'semester' => 1, 'track' => null])->firstOrFail();
        $email = 'smtp-failure@g.batstate-u.edu.ph';

        Mail::shouldReceive('mailer')
            ->once()
            ->andThrow(new \RuntimeException('SMTP connection failed.'));

        $this->post(route('register.store'), [
            'name' => 'SMTP Failure Student',
            'student_id' => '23-10005',
            'email' => $email,
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('registration_otp_key');

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_students_on_the_same_network_can_register_and_verify_independently(): void
    {
        $this->seed(BlockSeeder::class);
        Mail::fake();
        $block = Block::query()->where('section', '1101')->firstOrFail();

        foreach (range(1, 8) as $studentNumber) {
            $email = "student{$studentNumber}@g.batstate-u.edu.ph";
            $this->app['session.store']->flush();
            $this->withCookie(config('session.cookie'), Str::random(40))
                ->post(route('register.store'), $this->studentDetails($block, $email, sprintf('26-%05d', $studentNumber)))
                ->assertRedirect(route('register'))
                ->assertSessionHas('otp_sent');

            $code = Mail::sent(RegistrationEmailOtp::class, fn (RegistrationEmailOtp $mail): bool => $mail->hasTo($email))->sole()->code;
            $this->post(route('register.otp.verify'), ['otp' => $code])
                ->assertRedirect(route('login'));
        }

        $this->assertDatabaseCount('users', 8);
        Mail::assertSentCount(8);
    }

    public function test_start_and_resend_share_a_rate_limit_per_email(): void
    {
        $this->seed(BlockSeeder::class);
        Mail::fake();
        $block = Block::query()->where('section', '1101')->firstOrFail();
        $this->post(route('register.store'), $this->studentDetails($block, 'limited@g.batstate-u.edu.ph', '26-00001'))
            ->assertSessionHas('otp_sent');

        $this->post(route('register.otp.send'))->assertSessionHas('otp_sent');
        $this->post(route('register.otp.send'))->assertSessionHas('otp_sent');
        $this->post(route('register.otp.send'))->assertTooManyRequests();

        Mail::assertSentCount(3);
    }

    public function test_overlapping_registrations_keep_their_own_codes_and_reject_a_duplicate_email(): void
    {
        $this->seed(BlockSeeder::class);
        Mail::fake();
        $block = Block::query()->where('section', '1101')->firstOrFail();
        $details = $this->studentDetails($block, 'overlap@g.batstate-u.edu.ph', '26-00001');
        $firstSession = Str::random(40);
        $secondSession = Str::random(40);

        $this->withCookie(config('session.cookie'), $firstSession)
            ->post(route('register.store'), $details)
            ->assertSessionHas('otp_sent');
        $firstCode = Mail::sent(RegistrationEmailOtp::class)->sole()->code;

        $this->app['session.store']->flush();
        $this->withCookie(config('session.cookie'), $secondSession)
            ->post(route('register.store'), [...$details, 'student_id' => '26-00002'])
            ->assertSessionHas('otp_sent');
        $secondCode = Mail::sent(RegistrationEmailOtp::class)->last()->code;

        $this->app['session.store']->flush();
        $this->withCookie(config('session.cookie'), $firstSession)
            ->post(route('register.otp.verify'), ['otp' => $firstCode])
            ->assertRedirect(route('login'));

        $this->app['session.store']->flush();
        $this->withCookie(config('session.cookie'), $secondSession)
            ->post(route('register.otp.verify'), ['otp' => $secondCode])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => $details['email'], 'student_id' => '26-00001']);
    }

    public function test_student_id_must_be_seven_digits_and_unique(): void
    {
        $this->seed(BlockSeeder::class);
        Mail::fake();
        $block = Block::query()->where(['year_level' => 1, 'semester' => 1, 'track' => null])->firstOrFail();
        User::factory()->create(['student_id' => '24-74066']);

        $validDetails = [
            'name' => 'SR Code Student',
            'email' => 'sr-code-student@g.batstate-u.edu.ph',
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.store'), [...$validDetails, 'student_id' => '247406'])
            ->assertSessionHasErrors('student_id');

        $this->post(route('register.store'), [...$validDetails, 'student_id' => '24-74066'])
            ->assertSessionHasErrors('student_id');

        Mail::assertNothingSent();
    }

    public function test_registration_password_must_be_between_eight_and_twelve_characters(): void
    {
        $this->seed(BlockSeeder::class);
        Mail::fake();
        $block = Block::query()->where(['year_level' => 1, 'semester' => 1, 'track' => null])->firstOrFail();
        $details = [
            'name' => 'Password Limit Student',
            'student_id' => '23-10006',
            'email' => 'password-limit@g.batstate-u.edu.ph',
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
        ];

        $this->post(route('register.store'), [...$details, 'password' => 'short77', 'password_confirmation' => 'short77'])
            ->assertSessionHasErrors('password');

        $this->post(route('register.store'), [...$details, 'password' => 'too-long-password', 'password_confirmation' => 'too-long-password'])
            ->assertSessionHasErrors('password');

        Mail::assertNothingSent();
    }

    /** @return array{name: string, student_id: string, email: string, year_level: int, semester: int, block_id: int, password: string, password_confirmation: string} */
    private function studentDetails(Block $block, string $email, string $studentId): array
    {
        return [
            'name' => 'Student',
            'student_id' => $studentId,
            'email' => $email,
            'year_level' => 1,
            'semester' => 1,
            'block_id' => $block->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }
}
