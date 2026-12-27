{* HiTechCloud Reseller — admin. The page HTML is built and escaped in AdminPage.php; forms carry a marker replaced by the HostBill security token. *}
{capture name=hctoken}{securitytoken}{/capture}
<div class="hitechcloud-reseller" style="padding:10px 0">
{$hc_html|replace:'<!--HC_TOKEN-->':$smarty.capture.hctoken}
</div>
