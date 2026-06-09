<?php

use Livewire\Component;
use App\Models\User;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use App\Events\MessageNotif;
use Livewire\Attributes\On;

new class extends Component {
    //
    public $users;
    public $selectedUser;
    public string $newMessage;
    public $messages;
    public $authId;
    public $loginId;

    // public $selectedUser = null;
    // public $messages = collect();

    public function mount()
    {
        $this->users = User::whereNot('id', Auth::id())->latest()->get();
        $this->selectedUser = $this->users->first();
        $this->loginId = Auth::id();

        if ($this->selectedUser) {
            $this->loadMessage();
        } else {
            $this->messages = collect();
        }
    }

    public function loadMessage()
    {
        if (!$this->selectedUser) {
            $this->messages = collect();
            return;
        }
        $this->messages = Message::where(function ($query) {
            $query->where('sender_id', Auth::id())->where('receiver_id', $this->selectedUser->id);
        })
            ->orWhere(function ($query) {
                $query->where('sender_id', $this->selectedUser->id)->where('receiver_id', Auth::id());
            })
            ->get();
    }

    public function selectUser($userId)
    {
        $this->selectedUser = User::find($userId);
        $this->loadMessage();
    }

    public function render()
    {
        return $this->view()->layout('layouts::app')->title('Chat');
    }

    public function submit()
    {
        if (!$this->selectedUser) {
            return;
        }

        if (!$this->newMessage) {
            return;
        }

        $message = Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $this->selectedUser->id,
            'message' => $this->newMessage,
        ]);

        $this->messages->push($message);

        $this->newMessage = '';

        broadcast(new MessageNotif($message));
    }

    public function getListeners()
    {
        return [
            "echo-private:chat.{$this->loginId},.MessageNotif" => 'onMessageNotif',
        ];
    }

    // #[On('echo-private:chat.{loginId},MessageNotif')]
    public function onMessageNotif()
    {
        $this->loadMessage();
    }
};
?>

<div>


    <div
        class="flex h-[75vh] overflow-hidden rounded-xl border border-neutral-200 bg-white shadow dark:border-neutral-700 dark:bg-neutral-900">

        <div class="w-1/4 border-r border-neutral-200 bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800">

            <div class="border-b border-neutral-200 p-4 dark:border-neutral-700">
                <h2 class="font-bold text-neutral-700 dark:text-white">
                    Users
                </h2>
            </div>

            @if (!$selectedUser)
                <div class="text-gray-500">
                    Belum ada pengguna lain untuk diajak chat.
                </div>
            @else
                {{-- daftar chat --}}


                <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    @foreach ($users as $user)
                        <div wire:click="selectUser({{ $user->id }})"
                            class="c`ursor-pointer p-4 transition hover:bg-blue-100 dark:hover:bg-neutral-700 {{ $selectedUser->id === $user->id ? 'bg-blue-100 font-semibold' : '' }}">

                            <div class=" text-neutral-800 dark:text-white">
                                {{ $user->name }}
                            </div>

                            <div class="text-xs text-neutral-500">
                                {{ $user->email }}
                            </div>

                        </div>
                    @endforeach
                </div>

            @endif

        </div>

        <div class="flex w-3/4 flex-col">

            <div class="border-b border-neutral-200 bg-neutral-50 p-4 dark:border-neutral-700 dark:bg-neutral-800">

                <div class="font-semibold text-neutral-800 dark:text-white">
                    {{ $selectedUser?->name }}
                </div>

                <div class="text-xs text-neutral-500">
                    {{ $selectedUser?->email }}
                </div>

            </div>

            <div wire:key="chat-wrapper-{{ $selectedUser?->id }}" x-data="{
                isAtBottom: true,
                showScrollButton: false,
                checkScroll() {
                    const el = this.$refs.chatContainer;
                    if (!el) return;
                    const threshold = 150;
                    const distanceToBottom = el.scrollHeight - el.scrollTop - el.clientHeight;
                    this.isAtBottom = distanceToBottom < threshold;
                    this.showScrollButton = !this.isAtBottom;
                },
                scrollToBottom() {
                    const el = this.$refs.chatContainer;
                    if (!el) return;
                    el.scrollTop = el.scrollHeight;
                    this.isAtBottom = true;
                    this.showScrollButton = false;
                }
            }"
            x-init="
                const observer = new MutationObserver(() => {
                    $nextTick(() => {
                        if (isAtBottom) {
                            scrollToBottom();
                        }
                    });
                });
                observer.observe($refs.chatContainer, { childList: true });
                scrollToBottom();
            "
            class="relative flex-1 flex flex-col overflow-hidden"
            >
                <div x-ref="chatContainer" @scroll="checkScroll" class="flex-1 space-y-4 overflow-y-auto bg-neutral-50 p-4 dark:bg-neutral-900">
                    @foreach ($messages as $message)
                        <div class="flex {{ $message->sender_id === Auth::id() ? 'justify-end' : 'justify-start' }} ">
                            <div
                                class="max-w-xs rounded-2xl px-4 py-2 text-sm shadow
                                {{ $message->sender_id === Auth::id() ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800' }}">
                                {{ $message->message }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Floating Scroll to Bottom Button -->
                <button
                    x-show="showScrollButton"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-2"
                    @click="scrollToBottom"
                    type="button"
                    class="absolute bottom-4 right-4 flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:bg-blue-500 dark:hover:bg-blue-600"
                >
                    <svg class="h-5 w-5 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 13l-7 7-7-7m14-6l-7 7-7-7" />
                    </svg>
                </button>
            </div>

            <form wire:submit="submit"
                class="flex items-center gap-2 border-t border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">

                <input type="text" wire:model="newMessage" placeholder="Type your message..."
                    class="flex-1 rounded-full border border-neutral-300 px-4 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring focus:ring-blue-300 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white" />

                <button type="submit"
                    class="rounded-full bg-blue-600 px-5 py-2 text-sm text-white transition hover:bg-blue-700">

                    Send

                </button>

            </form>

        </div>

    </div>
</div>
