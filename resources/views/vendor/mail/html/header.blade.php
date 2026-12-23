@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ url('icons/icon-192.png') }}" class="logo" width="64" height="64" alt="TalentSys logo"><br>
{!! $slot !!}
</a>
</td>
</tr>
