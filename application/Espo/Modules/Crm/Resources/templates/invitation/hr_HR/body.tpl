<p>Predmet: {{name}}</p>
<p>Početak: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Prihvati</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Možda</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Odbij</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Pridruži se</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Prikaži zapis</a></p>
{{/if}}
