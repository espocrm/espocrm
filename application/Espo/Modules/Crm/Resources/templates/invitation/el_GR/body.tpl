<p>Θέμα: {{name}}</p>
<p>Έναρξη: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Αποδοχή</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Ίσως</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Απόρριψη</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Συμμετοχή</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Προβολή εγγραφής</a></p>
{{/if}}
