<table class="assets">
    <thead>
        <tr>
            <th scope="col">Asset</th>
            <th scope="col">Time left</th>
            <th scope="col">Status</th>
            <th scope="col">Renewal</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($assets as $asset)
            <tr class="tone-{{ $asset->status()->value }} @unless ($asset->is_active) inactive @endunless">
                <td class="cell-name">
                    <span class="type-icon" title="{{ $asset->type->label() }}"><x-icon :name="$asset->type->value"/></span>
                    <span>
                        <a class="asset-name" href="{{ route('assets.edit', $asset) }}">{{ $asset->name }}</a>
                        <span class="sub">{{ $asset->type->label() }}@if ($asset->hostname && $asset->hostname !== $asset->name) · {{ $asset->hostname }}@if ($asset->isSsl() && $asset->port !== 443):{{ $asset->port }}@endif @endif @if ($asset->vendor) · {{ $asset->vendor }}@endif</span>
                    </span>
                </td>
                <td class="cell-expires">
                    @if ($asset->expires_at)
                        <span class="days">{{ ucfirst(preg_replace('/^expires (in )?/', '', $asset->expiryText())) }}</span>
                        <span class="bar" title="Full bar: 90 days or more"><span style="width: {{ $asset->timeLeftPercent() }}%"></span></span>
                        <span class="sub">{{ $asset->expires_at->format('j M Y') }}</span>
                    @else
                        <span class="days">Unknown</span>
                    @endif
                </td>
                <td class="cell-status">
                    <span class="badges">
                        <span class="badge tone-{{ $asset->status()->value }}"><x-icon :name="$asset->status()->icon()"/> {{ $asset->status()->label() }}</span>
                        @if ($asset->checkFailed())
                            <span class="badge tone-check_failed"><x-icon name="alert"/> Check failed</span>
                        @endif
                        @unless ($asset->is_active)
                            <span class="badge">Inactive</span>
                        @endunless
                    </span>
                    @if ($asset->checkFailed())
                        <span class="sub">{{ $asset->last_check_error }}</span>
                    @endif
                    @if ($asset->isSsl())
                        <span class="sub">{{ $asset->last_checked_at ? 'Checked '.$asset->last_checked_at->format('j M, H:i') : 'Not checked yet' }}</span>
                    @endif
                </td>
                <td class="cell-cost">
                    @if ($asset->renewal_cost !== null)
                        <span class="amount">{{ App\Support\Money::format($asset->currency, $asset->renewal_cost) }}</span>
                    @endif
                    @if ($asset->renewal_cycle)
                        <span class="sub">{{ $asset->renewal_cycle->label() }}</span>
                    @endif
                </td>
                <td class="cell-actions">
                    <div class="actions">
                        @if ($asset->isSsl())
                            <form method="post" action="{{ route('assets.check', $asset) }}" data-busy="Checking">
                                @csrf
                                <button class="button small" type="submit"><x-icon name="refresh"/> <span>Check now</span></button>
                            </form>
                        @endif
                        <a class="button small square" href="{{ route('assets.edit', $asset) }}" aria-label="Edit {{ $asset->name }}" title="Edit"><x-icon name="edit"/></a>
                        @if ($showDelete ?? false)
                            <form method="post" action="{{ route('assets.destroy', $asset) }}" data-confirm="{{ $asset->name }}">
                                @csrf
                                @method('delete')
                                <button class="button small square danger" type="submit" aria-label="Delete {{ $asset->name }}" title="Delete"><x-icon name="trash"/></button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
