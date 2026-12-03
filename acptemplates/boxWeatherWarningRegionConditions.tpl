<section class="section">
    <h2 class="sectionTitle">{lang}wcf.acp.box.settings{/lang}</h2>

    <dl>
        <dt></dt>
        <dd>
            <label>
                <input type="checkbox" name="showWithoutWarnings" value="1"{if $showWithoutWarnings} checked{/if}>
                {lang}wcf.weatherWarning.box.settings.showWithoutWarnings{/lang}
            </label>
            <small>{lang}wcf.weatherWarning.box.settings.showWithoutWarnings.description{/lang}</small>
        </dd>
    </dl>

    {event name='fields'}
</section>
