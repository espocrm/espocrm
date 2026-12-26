<p>제목: {{name}}</p>
<p>시작: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">수락</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">미정</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">거절</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">참여</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">레코드 보기</a></p>
{{/if}}
