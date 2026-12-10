<div
    x-data="ahToastStack()"
    x-on:ah-toast.window="push($event.detail)"
    x-show="toasts.length > 0"
    x-cloak
    class="ah-toast-stack"
    aria-live="polite"
    aria-atomic="true"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div class="ah-toast" role="status">
            <span x-text="toast.message"></span>
            <button
                type="button"
                class="text-yellow-300 hover:text-white font-bold leading-none"
                @click="dismiss(toast.id)"
                aria-label="Dismiss message"
            >
                &times;
            </button>
        </div>
    </template>
</div>
