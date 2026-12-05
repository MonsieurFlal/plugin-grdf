function makeTariffRow(tariff = {}) {
    const row = document.createElement('tr')
    const dateCell = document.createElement('td')
    const subscriptionCell = document.createElement('td')
    const kwhCell = document.createElement('td')
    const actionCell = document.createElement('td')
    const date = document.createElement('input')
    const subscription = document.createElement('input')
    const kwh = document.createElement('input')
    const remove = document.createElement('button')

    date.type = 'date'
    date.className = 'form-control tariff-date'
    const now = new Date()
    const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
    date.value = tariff.start_date || today
    subscription.type = 'text'
    subscription.inputMode = 'decimal'
    subscription.className = 'form-control tariff-subscription'
    subscription.placeholder = 'Ex. 20,00'
    subscription.value = tariff.subscription_price ?? ''
    kwh.type = 'text'
    kwh.inputMode = 'decimal'
    kwh.className = 'form-control tariff-kwh'
    kwh.placeholder = 'Ex. 0,12'
    kwh.value = tariff.kwh_price ?? ''
    remove.type = 'button'
    remove.className = 'btn btn-danger bt_removeTariff'
    remove.textContent = 'Supprimer'

    dateCell.appendChild(date)
    subscriptionCell.appendChild(subscription)
    kwhCell.appendChild(kwh)
    actionCell.appendChild(remove)
    row.append(dateCell, subscriptionCell, kwhCell, actionCell)
    return row
}

function printEqLogic(_eqLogic) {
    const body = document.querySelector('#table_tariffs tbody')
    body.replaceChildren()

    let tariffs = []
    try {
        const raw = _eqLogic?.configuration?.tariff_history
        tariffs = typeof raw === 'string' ? JSON.parse(raw) : (raw || [])
    } catch (error) {
        console.error('Historique tarifaire invalide', error)
    }

    if (!Array.isArray(tariffs) || tariffs.length === 0) {
        body.appendChild(makeTariffRow())
        return
    }
    tariffs.forEach(tariff => body.appendChild(makeTariffRow(tariff)))
}

function addCmdToTable(_cmd) {
    const row = document.createElement('tr')
    const name = document.createElement('td')
    const type = document.createElement('td')
    const unit = document.createElement('td')
    const actions = document.createElement('td')

    name.textContent = _cmd.name || ''
    type.textContent = _cmd.type || ''
    unit.textContent = _cmd.unite || ''
    if (_cmd.type === 'action' && _cmd.id) {
        const test = document.createElement('a')
        test.className = 'btn btn-default btn-xs cmdAction'
        test.dataset.action = 'test'
        test.textContent = 'Rafraîchir'
        actions.appendChild(test)
    }
    row.className = 'cmd'
    row.dataset.cmd_id = _cmd.id || ''
    row.append(name, type, unit, actions)
    document.querySelector('#table_cmd tbody').appendChild(row)
}

document.addEventListener('click', event => {
    if (event.target.closest('#bt_addTariff')) {
        document.querySelector('#table_tariffs tbody').appendChild(makeTariffRow())
        return
    }
    const removeButton = event.target.closest('.bt_removeTariff')
    if (removeButton) {
        removeButton.closest('tr').remove()
        return
    }

    const saveButton = event.target.closest('.eqLogicAction[data-action="save"]')
    if (!saveButton) {
        return
    }

    const rows = [...document.querySelectorAll('#table_tariffs tbody tr')]
    const normalizePrice = value => String(value).trim().replace(',', '.')
    const tariffs = rows.map(row => ({
        start_date: row.querySelector('.tariff-date').value,
        subscription_price: normalizePrice(row.querySelector('.tariff-subscription').value),
        kwh_price: normalizePrice(row.querySelector('.tariff-kwh').value),
    }))
    const invalid = tariffs.some(tariff =>
        !tariff.start_date ||
        tariff.subscription_price === '' ||
        tariff.kwh_price === '' ||
        !Number.isFinite(Number(tariff.subscription_price)) ||
        !Number.isFinite(Number(tariff.kwh_price)) ||
        Number(tariff.subscription_price) < 0 ||
        Number(tariff.kwh_price) < 0
    )
    if (tariffs.length === 0 || invalid) {
        event.preventDefault()
        event.stopImmediatePropagation()
        alert('Renseignez au moins une période tarifaire valide.')
        return
    }

    const dates = tariffs.map(tariff => tariff.start_date)
    if (new Set(dates).size !== dates.length) {
        event.preventDefault()
        event.stopImmediatePropagation()
        alert('Une seule période tarifaire est autorisée par date d’effet.')
        return
    }
    document.querySelector('#tariff_history').value = JSON.stringify(tariffs)
}, true)
