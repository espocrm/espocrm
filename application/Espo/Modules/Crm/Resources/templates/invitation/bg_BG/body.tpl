<p>Тема: {{name}}</p>
<p>Начало: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Приемам</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Може би</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Отказвам</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Присъединяване</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Преглед на записа</a></p>
{{/if}}
