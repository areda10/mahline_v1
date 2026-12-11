@extends('layouts.admin')

@section('title', __('treasury.title'))

@section('content')
    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="page-header">
        <div>
            <h1>{{ __('treasury.title') }}</h1>
            <p class="muted">{{ __('treasury.subtitle') }}</p>
        </div>
    </div>

    <section class="card">
        <h2>{{ __('treasury.accounts') }}</h2>
        @if($accounts->isEmpty())
            <p class="empty">{{ __('treasury.no_accounts') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('treasury.account_name') }}</th>
                            <th>{{ __('treasury.account_type') }}</th>
                            <th>{{ __('treasury.institution') }}</th>
                            <th>{{ __('treasury.balance') }}</th>
                            <th>{{ __('treasury.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $account)
                            <tr>
                                <td>{{ $account->name }}</td>
                                <td>{{ __('treasury.types.'.$account->account_type) }}</td>
                                <td>{{ $account->institution_name ?: '—' }}</td>
                                <td>{{ str_replace('.', ',', (string) $account->current_balance) }} {{ $account->currency }}</td>
                                <td>{{ $account->is_active ? __('treasury.active') : __('treasury.inactive') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('treasury.create_account') }}</h2>
        <form method="POST" action="{{ route('backoffice.treasury.accounts.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="account-name">{{ __('treasury.account_name') }}</label>
                    <input id="account-name" type="text" name="name" value="{{ old('name') }}" maxlength="120" required>
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="account-type">{{ __('treasury.account_type') }}</label>
                    <select id="account-type" name="account_type" required>
                        <option value="cash">{{ __('treasury.types.cash') }}</option>
                        <option value="bank" @selected(old('account_type') === 'bank')>{{ __('treasury.types.bank') }}</option>
                    </select>
                </div>
                <div class="field">
                    <label for="opening-balance">{{ __('treasury.opening_balance') }}</label>
                    <input id="opening-balance" type="text" inputmode="decimal" name="opening_balance" value="{{ old('opening_balance', '0.00') }}" pattern="[0-9]+([.][0-9]{1,2})?" required>
                    @error('opening_balance')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="institution-name">{{ __('treasury.institution') }}</label>
                    <input id="institution-name" type="text" name="institution_name" value="{{ old('institution_name') }}" maxlength="160">
                </div>
                <div class="field">
                    <label for="account-reference">{{ __('treasury.account_reference') }}</label>
                    <input id="account-reference" type="text" name="account_reference" value="{{ old('account_reference') }}" maxlength="80">
                </div>
            </div>
            <button class="button" type="submit">{{ __('treasury.save_account') }}</button>
        </form>
    </section>

    <section class="card">
        <h2>{{ __('treasury.create_category') }}</h2>
        <form method="POST" action="{{ route('backoffice.treasury.categories.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="category-name">{{ __('treasury.category_name') }}</label>
                    <input id="category-name" type="text" name="name" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="category-slug">{{ __('treasury.category_slug') }}</label>
                    <input id="category-slug" type="text" name="slug" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" required>
                </div>
                <div class="field">
                    <label for="category-type">{{ __('treasury.category_type') }}</label>
                    <select id="category-type" name="category_type" required>
                        <option value="income">{{ __('treasury.income') }}</option>
                        <option value="expense">{{ __('treasury.expense') }}</option>
                    </select>
                </div>
            </div>
            <button class="button" type="submit">{{ __('treasury.save_category') }}</button>
        </form>
    </section>

    <section class="card">
        <h2>{{ __('treasury.record_operation') }}</h2>
        <div class="form-grid">
            <form method="POST" action="{{ route('backoffice.treasury.income.store') }}">
                @csrf
                <h3>{{ __('treasury.income') }}</h3>
                <div class="field">
                    <label>{{ __('treasury.account') }}</label>
                    <select name="account_id" required>
                        @foreach($accounts->where('is_active', true) as $account)
                            <option value="{{ $account->getKey() }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('treasury.category') }}</label>
                    <select name="category_id" required>
                        @foreach($incomeCategories as $category)
                            <option value="{{ $category->getKey() }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('treasury.amount') }}</label>
                    <input type="text" inputmode="decimal" name="amount" pattern="[0-9]+([.][0-9]{1,2})?" required>
                </div>
                <div class="field">
                    <label>{{ __('treasury.date') }}</label>
                    <input type="date" name="occurred_on" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="field">
                    <label>{{ __('treasury.description') }}</label>
                    <input type="text" name="description" maxlength="500">
                </div>
                <button class="button" type="submit">{{ __('treasury.post_income') }}</button>
            </form>
            <form method="POST" action="{{ route('backoffice.treasury.expenses.store') }}">
                @csrf
                <h3>{{ __('treasury.expense') }}</h3>
                <div class="field">
                    <label>{{ __('treasury.account') }}</label>
                    <select name="account_id" required>
                        @foreach($accounts->where('is_active', true) as $account)
                            <option value="{{ $account->getKey() }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('treasury.category') }}</label>
                    <select name="category_id" required>
                        @foreach($expenseCategories as $category)
                            <option value="{{ $category->getKey() }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('treasury.amount') }}</label>
                    <input type="text" inputmode="decimal" name="amount" pattern="[0-9]+([.][0-9]{1,2})?" required>
                </div>
                <div class="field">
                    <label>{{ __('treasury.date') }}</label>
                    <input type="date" name="occurred_on" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="field">
                    <label>{{ __('treasury.description') }}</label>
                    <input type="text" name="description" maxlength="500">
                </div>
                <button class="button" type="submit">{{ __('treasury.post_expense') }}</button>
            </form>
        </div>
    </section>

    <section class="card">
        <h2>{{ __('treasury.recent_transactions') }}</h2>
        @if($transactions->isEmpty())
            <p class="empty">{{ __('treasury.no_transactions') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('treasury.date') }}</th>
                            <th>{{ __('treasury.type') }}</th>
                            <th>{{ __('treasury.account') }}</th>
                            <th>{{ __('treasury.category') }}</th>
                            <th>{{ __('treasury.description') }}</th>
                            <th>{{ __('treasury.amount') }}</th>
                            <th>{{ __('treasury.balance_after') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->occurred_on->format('d/m/Y') }}</td>
                                <td>{{ $transaction->transaction_type === 'opening_balance' ? __('treasury.opening_balance_entry') : __('treasury.'.$transaction->transaction_type) }}</td>
                                <td>{{ $transaction->account?->name ?? '—' }}</td>
                                <td>{{ $transaction->category?->name ?? '—' }}</td>
                                <td>{{ $transaction->description ?: '—' }}</td>
                                <td>{{ str_replace('.', ',', (string) $transaction->amount) }} {{ $transaction->currency }}</td>
                                <td>{{ str_replace('.', ',', (string) $transaction->balance_after) }} {{ $transaction->currency }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
