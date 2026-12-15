<?php

use App\Enums\RoleName;
use App\Mail\AdminMessage;
use App\Models\User;
use App\Services\MailboxService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole(RoleName::Admin->value));
});

/** A mailbox holding one message, without any mail server. */
function fakeMailbox(array $message = []): void
{
    $summary = ['uid' => 7, 'from' => 'mona@example.com', 'name' => 'Mona', 'subject' => 'Question', 'date' => null, 'seen' => false];
    test()->mock(MailboxService::class, function ($mock) use ($summary, $message) {
        $mock->shouldReceive('configured')->andReturn(true);
        $mock->shouldReceive('address')->andReturn('noreply@agsync.dev');
        $mock->shouldReceive('latest')->andReturn(['total' => 1, 'messages' => [$summary]]);
        $mock->shouldReceive('find')->andReturn([...$summary, 'html' => '<p>Hi<script>x()</script></p>', 'text' => 'Hi', 'files' => ['a.pdf'], ...$message]);
        $mock->shouldReceive('attachment')->andReturn(['name' => 'a.html', 'content' => '<b>x</b>']);
    });
}

test('the inbox lists messages and opens one inside a frame that runs nothing', function () {
    fakeMailbox();

    $this->get(route('admin.inbox.index'))->assertInertia(fn ($page) => $page->component('admin/inbox/Index')
        ->has('messages', 1)->where('messages.0.from', 'mona@example.com')->where('problem', null));
    $this->get(route('admin.inbox.show', 7))->assertInertia(fn ($page) => $page->component('admin/inbox/Show')
        ->where('message.html', fn (string $html) => str_contains($html, "default-src 'none'")));
    $this->get(route('admin.inbox.attachment', [7, 0]))->assertDownload('a.html')
        ->assertHeader('content-type', 'application/octet-stream');
});

test('a reply goes to whoever wrote, whatever the form says', function () {
    Mail::fake();
    fakeMailbox();

    $this->post(route('admin.inbox.reply', 7), ['body' => 'Hello', 'to' => 'other@example.com'])->assertSessionHasNoErrors();

    Mail::assertSent(AdminMessage::class, fn (AdminMessage $mail) => $mail->hasTo('mona@example.com') && $mail->heading === 'Re: Question');
    Mail::assertSentCount(1);
});

test('without a mailbox password the page says so', function () {
    config(['mailbox.password' => null]);

    $this->get(route('admin.inbox.index'))->assertOk()->assertInertia(fn ($page) => $page->where('problem', 'not_configured'));
});

test('the inbox needs permission', function () {
    fakeMailbox();
    $this->actingAs(User::factory()->create()->assignRole(RoleName::ProjectManager->value));

    $this->get(route('admin.inbox.index'))->assertForbidden();
    $this->get(route('admin.inbox.show', 7))->assertForbidden();
});
