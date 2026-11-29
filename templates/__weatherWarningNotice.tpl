{if !$__wcf->user->userID || $__wcf->user->getUserOption('weatherWarningRegionEnable')}
	{assign var='__weatherWarningNoticeLevel' value=$__wcf->getUserWeatherWarningHandler()->getNoticeLevel()}
	{if $__weatherWarningNoticeLevel}
		{if !$__wcf->getUserWeatherWarningHandler()->isDefaultRegion()}
			<p class="{if $__weatherWarningNoticeLevel >= 3}error{else}warning{/if}">{lang}wcf.weatherWarning.notice{/lang}</p>
		{elseif WEATHER_WARNING_NOTICE_DEFAULT_REGION}
			<p class="{if $__weatherWarningNoticeLevel >= 3}error{else}warning{/if}">{lang}wcf.weatherWarning.notice.defaultRegion{/lang}</p>
		{/if}
	{/if}
{/if}
