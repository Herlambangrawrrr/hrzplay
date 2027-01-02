@if($available)
<dialog id="rxGuide" aria-labelledby="rxGuideTitle">
    <div class="rx-dialogHead">
        <h2 id="rxGuideTitle" tabindex="-1" autofocus>{{ __('robux.guide_modal_title') }}</h2>
        <button type="button" data-close aria-label="{{ __('robux.guide_modal_close') }}"><svg class="ri" aria-hidden="true"><use href="#rx-close"/></svg></button>
    </div>
    <div class="rx-body">
        <ol>
            @for($step = 1; $step <= 5; $step++)
                <li>{{ __('robux.guide_modal_step_' . $step) }}</li>
            @endfor
        </ol>
        <p>{{ __('robux.guide_modal_note') }}</p>
        <button type="button" data-close class="rx-primary">{{ __('robux.guide_modal_done') }}</button>
    </div>
</dialog>

<dialog id="rxAccount"
        aria-labelledby="rxAccountTitle"
        aria-describedby="rxAccountWarning rxIdentity">

    <div class="rx-accountBody">

        <!-- Header -->
        <header class="rx-accountHeader">

            <div class="rx-accountBrand">
                <svg aria-hidden="true">
                    <use href="#rx-game"/>
                </svg>
                <span>Roblox</span>
            </div>

            <button type="button"
                    id="rxAccountClose"
                    class="rx-accountClose"
                    aria-label="{{ __('robux.close_check') }}">

                <svg class="ri" aria-hidden="true">
                    <use href="#rx-close"/>
                </svg>

            </button>

        </header>

        <!-- Heading -->
        <div class="rx-accountHeading">

            <h2 id="rxAccountTitle"
                tabindex="-1"
                autofocus>
                {{ __('robux.confirm') }}
            </h2>

            <p>
                {{ __('robux.check') }}
            </p>

        </div>

        <!-- Player profile -->
        <div class="rx-verified">

            <div class="rx-playerRow">

                <div class="rx-avatar">

                    <svg id="rxAvatarFallback"
                         class="rx-avatarFallback"
                         aria-hidden="true">
                        <use href="#rx-user"/>
                    </svg>

                    <img id="rxAvatar"
                         width="76"
                         height="76"
                         alt=""
                         decoding="async"
                         referrerpolicy="no-referrer"
                         hidden>

                </div>

                <div id="rxIdentity"
                     class="rx-playerInfo">

                    <strong id="rxDisplayName"
                            dir="auto"></strong>

                    <span id="rxUsername"
                          dir="auto"></span>

                </div>

                <svg class="ri rx-playerCheck"
                     aria-label="{{ __('robux.found') }}">
                    <use href="#rx-check"/>
                </svg>

            </div>

            <div class="rx-playerMeta">
                <span>User ID</span>
                <strong id="rxPlayerId"></strong>
            </div>

        </div>

        <!-- Information -->
        <div class="rx-accountNotice">

            <svg class="ri" aria-hidden="true">
                <use href="#rx-info"/>
            </svg>

            <p id="rxAccountWarning">
                {{ __('robux.warning') }}
            </p>

        </div>

    </div>

    <!-- Actions -->
    <footer class="rx-accountActions">

        <button type="button"
                id="rxEdit"
                class="rx-accountSecondary">
            {{ __('robux.edit') }}
        </button>

        <button type="button"
                id="rxAccept"
                class="rx-primary">
            {{ __('robux.confirm') }}
        </button>

    </footer>

</dialog>

<dialog id="rxReview" aria-labelledby="rxReviewTitle">
    <div class="rx-dialogHead">
        <h2 id="rxReviewTitle" tabindex="-1" autofocus>{{ __('robux.review') }}</h2>
        <button type="button" data-close aria-label="{{ __('robux.back') }}"><svg class="ri" aria-hidden="true"><use href="#rx-close"/></svg></button>
    </div>
    <div class="rx-body">
        <dl class="rx-lines">
            <div><dt>{{ __('checkout_form.player') }}</dt><dd data-sum="user"></dd></div>
            <div><dt>{{ __('robux.num') }}</dt><dd data-sum="qty"></dd></div>
            <div><dt>{{ __('robux.rate') }}</dt><dd data-sum="rate"></dd></div>
            <div><dt>{{ __('robux.normal') }}</dt><dd data-sum="regular"></dd></div>
            <div class="rx-savings" hidden><dt data-sum="source">{{ __('robux.discount') }}</dt><dd data-sum="discount"></dd></div>
            <div><dt>{{ __('robux.method') }}</dt><dd data-sum="method"></dd></div>
            <div><dt>Email</dt><dd data-sum="email"></dd></div>
            <div id="rxReviewPhone" hidden><dt>{{ __('robux.phone') }}</dt><dd data-sum="phone"></dd></div>
        </dl>
        @if($sandbox)
            <p class="rx-notice">{{ $preview ? __('robux.preview') : __('robux.sandbox') }}</p>
        @endif
        <p>{{ __('robux.agree') }}</p>
        <p class="rx-error" role="alert" id="rxServer" tabindex="-1" hidden></p>
    </div>
    <footer class="rx-reviewActions">
        <dl class="rx-lines">
            <div class="rx-grand"><dt>{{ __('robux.due') }}</dt><dd data-sum="total"></dd></div>
        </dl>
        <button id="rxOrder" type="button" class="rx-primary">{{ $preview ? __('robux.done') : __('checkout.create') }}</button>
        <button type="button" data-close class="rx-text">{{ __('robux.back') }}</button>
    </footer>
</dialog>
@endif
