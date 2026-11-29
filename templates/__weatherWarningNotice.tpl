{if !$__wcf->user->userID || $__wcf->user->getUserOption('weatherWarningRegionEnable')}
	{assign var='__weatherWarningHandler' value=$__wcf->getUserWeatherWarningHandler()}
	{assign var='__weatherWarningNoticeLevel' value=$__weatherWarningHandler->getNoticeLevel()}
	{if $__weatherWarningNoticeLevel && !$__weatherWarningHandler->isNoticeDismissed() && (!$__weatherWarningHandler->isDefaultRegion() || WEATHER_WARNING_NOTICE_DEFAULT_REGION)}
		<p class="{if $__weatherWarningNoticeLevel >= 3}error{else}warning{/if} weatherWarningNotice" data-fingerprints="{implode from=$__weatherWarningHandler->getNoticeFingerprints() item=__weatherWarningFingerprint glue=','}{$__weatherWarningFingerprint}{/implode}">
			<button type="button" class="weatherWarningNotice__dismiss jsTooltip" title="{lang}wcf.weatherWarning.notice.dismiss{/lang}">
				{icon name='xmark'}
			</button>
			{if $__weatherWarningHandler->isDefaultRegion()}
				{lang}wcf.weatherWarning.notice.defaultRegion{/lang}
			{else}
				{lang}wcf.weatherWarning.notice{/lang}
			{/if}
		</p>

		<script data-relocate="true">
			require(['Daries/WeatherWarning/Ui/Notice/Dismiss'], ({ setup }) => setup());
		</script>
	{/if}
{/if}
