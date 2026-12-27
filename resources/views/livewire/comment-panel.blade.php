<section class="comment-panel">
    <h2>留言</h2>
    <div class="comment-tools">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="搜尋留言" aria-label="搜尋留言" />
        <select wire:model.live="sort" aria-label="留言排序">
            <option value="latest">最新</option>
            <option value="oldest">最舊</option>
        </select>
    </div>

    <div class="comment-list">
        @forelse($comments as $comment)
            <article class="comment-item">
                <p>{{ \App\Support\CommentText::display($comment->content) }}</p>
                <small>{{ $comment->authorName }} • {{ $comment->createdAt->format('Y-m-d H:i') }}</small>
            </article>
        @empty
            <p class="empty">找不到留言</p>
        @endforelse
    </div>

    @if(! $isGuest)
        <form wire:submit="submit" class="comment-form">
            <label>
                名稱
                <input type="text" wire:model.live="authorName" placeholder="你的顯示名稱" />
            </label>
            <label>
                留言
                <textarea wire:model.live="content" rows="4" placeholder="分享你的想法..."></textarea>
            </label>
            @error('content') <p class="error">{{ $message }}</p> @enderror
            <button type="submit">送出留言</button>
        </form>
    @endif
</section>
