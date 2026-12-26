<p>件名：{{name}}</p>
<p>開始：{{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">承諾</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">仮承諾</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">辞退</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">参加</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">レコードを表示</a></p>
{{/if}}
