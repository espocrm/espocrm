<p>Subjek: {{name}}</p>
<p>Mulai: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
<p><a href="{{recordUrl}}">Lihat data</a></p>
{{/if}}
