{if !$__wcf->user->userID || $__wcf->user->getUserOption('weatherWarningRegionEnable')}
	{if $__wcf->getUserWeatherWarningHandler()->hasWarnings()}
		{if !$__wcf->getUserWeatherWarningHandler()->isDefaultRegion()}
			<p class="warning">{lang}wcf.weatherWarning.notice{/lang}</p>
		{elseif WEATHER_WARNING_NOTICE_DEFAULT_REGION}
			<p class="warning">{lang}wcf.weatherWarning.notice.defaultRegion{/lang}</p>
		{/if}
	{/if}
{/if}
