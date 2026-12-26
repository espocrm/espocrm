<p>主旨：{{name}}</p>
<p>開始時間：{{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">接受</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">暫定</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">拒絕</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">加入</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">檢視記錄</a></p>
{{/if}}
