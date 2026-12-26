<p>Chủ đề: {{name}}</p>
<p>Bắt đầu: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Đồng ý tham gia</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Chưa chắc chắn</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Từ chối</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Tham gia</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Xem bản ghi</a></p>
{{/if}}
