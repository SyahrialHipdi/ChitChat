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

            <div x-data x-init="
                const observer = new MutationObserver(() => {
                    $nextTick(() => { $el.scrollTop = $el.scrollHeight });
                });
                observer.observe($el, { childList: true });
                $el.scrollTop = $el.scrollHeight;
            " class="flex-1 space-y-4 overflow-y-auto bg-neutral-50 p-4 dark:bg-neutral-900">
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
