<details id="rxAbout" class="rx-information">
    <summary class="rx-text"><svg class="ri" aria-hidden="true"><use href="#rx-info"/></svg><span class="rx-more">{{ __('robux.detail') }}</span></summary>
    <div class="rx-body rx-informationBody">
        <section id="rxIntro" tabindex="-1">
            <p>{{ __('robux.intro') }}</p>
            @if($sandbox)
                <p class="rx-notice">{{ __('robux.sandbox') }}</p>
            @endif
        </section>
        <section>
            <h3>{{ __('robux.content_quantity') }}</h3>
            <p>{{ __('robux.content_choice', ['range' => $range]) }}</p>
            <p>{{ __('robux.content_pricing') }}</p>
        </section>
        <section id="rxFind" tabindex="-1">
            <h3>{{ __('robux.guide') }}</h3>
            <p>{{ __('robux.content_username') }}</p>
            <ol>
                <li>{{ __('robux.step1') }}</li>
                <li>{{ __('robux.step2') }}</li>
                <li>{{ __('robux.step3') }}</li>
            </ol>
        </section>
        <section>
            <h3>{{ __('robux.content_order') }}</h3>
            <ol>
                @foreach (range(1, 6) as $step)
                    <li>{{ __('robux.content_order_'.$step) }}</li>
                @endforeach
            </ol>
        </section>
        <section>
            <h3>{{ __('robux.content_payment') }}</h3>
            <p>{{ __('robux.content_payment_text') }}</p>
        </section>
        <section>
            <h3>{{ __('robux.content_limits') }}</h3>
            <p>{{ __('robux.content_limits_text') }}</p>
        </section>
        <section id="rxRules" tabindex="-1">
            <h3>{{ __('robux.terms') }}</h3>
            <p>{{ __('robux.deadline') }}</p>
            <p>{{ __('robux.delivery') }}</p>
        </section>
        <section>
            <h3>{{ __('robux.faq') }}</h3>
            @foreach (['what'=>'what_a','content_display'=>'content_username','how'=>'how_a','amounts'=>'amounts_a','content_password'=>'content_password_a','methods'=>'content_payment_text','content_pending'=>'content_pending_a','mistake'=>'mistake_a'] as $q=>$a)
                <details><summary>{{ __('robux.'.$q) }}</summary><p>{{ __('robux.'.$a) }}</p></details>
            @endforeach
        </section>
        <section>
            <h3>{{ __('robux.refs') }}</h3>
            <p>{{ __('robux.gift') }}</p>
            <a href="https://www.roblox.com/" rel="noopener noreferrer" target="_blank">{{ __('robux.content_home') }}</a>
            <a href="https://en.help.roblox.com/" rel="noopener noreferrer" target="_blank">{{ __('robux.content_help') }}</a>
            <a href="https://www.roblox.com/info/terms" rel="noopener noreferrer" target="_blank">{{ __('robux.content_terms') }}</a>
        </section>
        <button type="button" class="rx-text" data-collapse-info>{{ __('robux.content_less') }}</button>
    </div>
</details>
